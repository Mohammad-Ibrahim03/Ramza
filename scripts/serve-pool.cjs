// Local development only. Run from project root with node scripts/serve-pool.cjs [port].
const {spawn} = require('node:child_process');
const http = require('node:http');
const net = require('node:net');
const path = require('node:path');
const fs = require('node:fs');
const host = '127.0.0.1';
const port = Number(process.argv[2] || 8136);
const php = process.argv[3] || 'php';
const extensions = process.argv[4] === 'loaded' ? [] : ['-d', 'zend_extension=php_opcache.dll'];
const parentPid = Number(process.argv[5]);
if (!Number.isInteger(port) || port < 1024 || port > 55000) throw Error('Invalid port');
if (fs.existsSync('bootstrap/cache/config.php')) throw Error('Requires uncached local configuration');
const children = [];
const workers = [];
let scannerConfig;
const uploads = [];
const waiting = [];
const deliveries = new Set();
// Keep request streams paused until a scanner slot opens. Never replay a POST.
function dispatchUploads() {
    for (const worker of uploads) {
        if (worker.active) continue;
        const index = waiting.findIndex(job => !job.lane.busy);
        if (index < 0) break;
        const [job] = waiting.splice(index, 1);
        job.lane.busy = true;
        job.start(worker);
    }
}
const sessionName = process.argv[7];
const uploading = new Map();
// Local scheduling only. Laravel re-encrypts the session cookie on responses,
// so concurrent tabs may present different ciphertext for the same lock.
const laneName = 'ramza_lane_'+port;
const newLane = () => require('node:crypto').randomUUID();

// One resident scanner for this local pool only. Never expose clamd on the LAN.
async function startScanner(binary) {
    if (!binary || !fs.existsSync(binary)) return;
    const dir = path.dirname(binary);
    const daemon = path.join(dir,'clamd.exe');
    if (!fs.existsSync(daemon) || !fs.existsSync(path.join(dir,'clamdscan.exe'))) return;
    const reservation = net.createServer();
    await listen(reservation,0);
    const scanPort = reservation.address().port;
    await new Promise(resolve=>reservation.close(resolve));
    const scratch = path.resolve('storage/app/private/clam-tmp');
    fs.mkdirSync(scratch,{recursive:true});
    const file = path.join(scratch,'pool-'+require('node:crypto').randomUUID()+'.conf');
    fs.writeFileSync(file,[
        'Foreground yes','TCPSocket '+scanPort,'TCPAddr '+host,
        'DatabaseDirectory "'+path.join(dir,'database')+'"','TemporaryDirectory "'+scratch+'"',
        'EnableShutdownCommand no','EnableReloadCommand no','EnableStatsCommand no','EnableVersionCommand no',
        'MaxThreads 2','MaxFileSize 100M','MaxScanSize 150M','StreamMaxLength 80M',
        'AlertExceedsMax yes','ConcurrentDatabaseReload no'
    ].join('\n')+'\n');
    const child = spawn(daemon,['--config-file='+file],{cwd:dir,windowsHide:true,stdio:['ignore','ignore','pipe']});
    children.push(child);
    child.stderr.on('data',data=>console.warn('ClamAV:',data.toString().trim()));
    const cleanup = () => {
        for (const suffix of ['.ready','']) fs.rmSync(file+suffix,{force:true});
    };
    child.once('error',cleanup);
    child.once('exit',()=>{cleanup();console.warn('RAMZA | scanner stopped, using standalone scans')});
    process.once('exit',cleanup);
    scannerConfig=file;
    const probe = () => {
        if (child.exitCode!==null || !fs.existsSync(file)) return;
        const socket = net.connect(scanPort,host,()=>socket.write('zPING\0'));
        socket.setTimeout(1200,()=>socket.destroy());
        socket.on('error',()=>{});
        socket.on('data',data=>{
            if (data.toString().startsWith('PONG') && fs.existsSync(file)) {
                fs.writeFileSync(file+'.ready','ready');
                console.log('RAMZA | local ClamAV ready');
            }
            socket.destroy();
        });
        socket.on('close',()=>{
            if (!fs.existsSync(file+'.ready')) setTimeout(probe,500).unref();
        });
    };
    probe();
}
const testing = process.env.APP_ENV === 'testing';
if (testing && !/^ramza_qa_\w+$/.test(process.env.DB_DATABASE || '')) throw Error('Expected isolated database');
const listen = (server, port) => new Promise((resolve,reject)=>{
    server.once('error',reject);
    server.listen(port, host, resolve);
});
async function startWorker(index) {
    const reservation = net.createServer();
    await listen(reservation, 0);
    const target = reservation.address().port;
    await new Promise(resolve => reservation.close(resolve));
    const child = spawn(php, [...extensions,'-d','opcache.enable=1',
        '-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-d','opcache.revalidate_freq=0',
        '-S',host+':'+target,path.resolve('server.php')], {
        cwd:'public', windowsHide:true, stdio:'ignore',
        env:{...process.env,RAMZA_LOCAL_CLAMD:scannerConfig || '',RAMZA_SESSION_BLOCK:'true',APP_URL:'http://'+host+':'+port}
    });
    children.push(child);
    child.once('exit',()=>process.exit(1));
    for(let i=0;i<60;i++){
        if(await new Promise(resolve=>{
            const probe=net.connect(target,host,()=>{probe.destroy();resolve(true)});
            probe.once('error',()=>resolve(false));
        })) return {target,index,active:0};
        await new Promise(resolve=>setTimeout(resolve,100));
    }
    throw Error('PHP worker unavailable');
}
let stopping = false;
function startDeliveryWorker() {
    const child = spawn(php, ['artisan','queue:work','database','--queue=deliveries','--sleep=1','--timeout=420','--tries=1'], {
        windowsHide:true, stdio:['ignore','ignore','inherit'],
        env:{...process.env, RAMZA_LOCAL_CLAMD:scannerConfig || '', DB_QUEUE_RETRY_AFTER:'480', APP_URL:'http://'+host+':'+port}
    });
    children.push(child);
    child.once('exit', () => {
        children.splice(children.indexOf(child), 1);
        if (!stopping) setTimeout(startDeliveryWorker, 2000);
    });
}
function stop(){stopping=true; for(const child of children) child.kill()}
process.on('exit',stop);
process.on('SIGINT',()=>process.exit());
process.on('SIGTERM',()=>process.exit());
if(process.send) process.on('disconnect',()=>process.exit());
if (parentPid) setInterval(() => {
    try { process.kill(parentPid, 0); } catch { process.exit(); }
}, 1000).unref();
let cursor=0;
const server=http.createServer((req,res)=>{
    if(![host+':'+port,'localhost:'+port].includes(req.headers.host)||!req.url.startsWith('/')){
        res.writeHead(400);return res.end();
    }
    if(!workers.length || !uploads.length){res.writeHead(503);return res.end()}
    // Leave all four interactive workers free during a scan. Requests for the
    // same locked session queue behind its upload, outside the other workers.
    // Older tabs use multipart sendBeacon on pagehide. Queuing a beacon behind
    // another user's scan would also pin the next navigation to that worker.
    const pathname = req.url.split('?',1)[0];
    const upload = req.method==='POST' && pathname!=='/analytics'
        && /^multipart\/form-data\b/i.test(req.headers['content-type'] || '');
    const cookies = (req.headers.cookie || '').split(';').map(v=>v.trim());
    const lane = cookies.find(v=>v.startsWith(laneName+'='))?.slice(laneName.length+1);
    const known = /^[a-f0-9-]{36}$/.test(lane || '');
    const session = known ? lane : cookies.find(v=>sessionName && v.startsWith(sessionName+'='));
    const issueLane = !known && !upload;

    const min=Math.min(...workers.map(w=>w.active));
    while(workers[cursor].active!==min) cursor=(cursor+1)%workers.length;
    const asset = (req.method==='GET' || req.method==='HEAD')
        && /^\/(?:css|js|studio|images|fonts)\//.test(pathname);
    if (upload || (!asset && uploading.has(session))) {
        if (waiting.length >= 12) {
            res.writeHead(429, {'Retry-After':'15','Connection':'close'});
            return res.end('Upload queue busy');
        }
        // Reserve the project on arrival, before a smaller duplicate can overtake
        // its file scan. Laravel still authorizes and locks the actual transition.
        const project = upload && /^\/projects\/([0-9a-f-]{36})\/deliver\/?$/i.exec(pathname)?.[1]?.toLowerCase();
        if (project && deliveries.has(project)) {
            res.writeHead(409, {'Connection':'close'});
            return res.end('Delivery already pending');
        }
        if (project) deliveries.add(project);
        const lane = uploading.get(session) || {busy:false, pending:0};
        if (session) uploading.set(session,lane);
        lane.pending++;
        const finish = () => {
            if (project) deliveries.delete(project);
            if (--lane.pending === 0 && session) uploading.delete(session);
            dispatchUploads();
        };
        const job = {lane, start: worker => forward(worker, () => {
            lane.busy = false;
            finish();
        })};
        waiting.push(job);
        res.once('close', () => {
            const i = waiting.indexOf(job);
            if (i < 0) return;
            waiting.splice(i,1);
            finish();
        });
        dispatchUploads();
        return;
    }
    forward(workers[cursor]);
    cursor=(cursor+1)%workers.length;

    function forward(worker, done) {
        worker.active++;
        const headers={...req.headers,connection:'close'};
        for(const name of ['proxy-authorization','proxy-connection','upgrade','keep-alive','expect']) delete headers[name];
        const upstream=http.request({host,port:worker.target,path:req.url,method:req.method,headers,agent:false},reply=>{
            const out={...reply.headers};
            if (issueLane && reply.headers['set-cookie']?.some(v=>v.startsWith(sessionName+'='))) {
                out['set-cookie'] = [...reply.headers['set-cookie'],
                    laneName+'='+newLane()+'; Path=/; HttpOnly; SameSite=Lax'];
            }
            delete out.connection;
            delete out['keep-alive'];
            if(testing) out['x-qa-worker']=String(worker.index);
            res.writeHead(reply.statusCode,out);
            reply.on('aborted',()=>res.destroy());
            if (res.destroyed) reply.resume(); else reply.pipe(res);
        });
        upstream.once('close',()=>{
            worker.active--;
            done?.();
        });
        upstream.once('error',()=>{
            if(res.headersSent) return res.destroy();
            res.writeHead(502);res.end();
        });
        // An abandoned, fully streamed upload can still hold Laravel's lock.
        // Keep tracking its worker until PHP actually finishes.
        res.once('close',()=>{
            if (!res.writableFinished && !(upload && req.complete)) upstream.destroy();
        });
        req.pipe(upstream);
    }
});
(async()=>{
    await listen(server,port);
    try {
        await startScanner(process.argv[6]);
    } catch (error) {
        console.warn('RAMZA | using standalone upload scanner:',error.message);
    }
    const pool=await Promise.all([1,2,3,4,5,6].map(startWorker));
    uploads.push(...pool.splice(4));
    workers.push(...pool);
    if (!testing || process.env.RAMZA_TEST_DELIVERIES === '1') {
        startDeliveryWorker();
        startDeliveryWorker();
    }
    console.log('RAMZA | 4 PHP workers + 2 upload workers | http://'+host+':'+port+' | Ctrl+C to stop');
    if(process.send)process.send('ready');
})().catch(e=>{console.error(e.message);process.exit(1)});
