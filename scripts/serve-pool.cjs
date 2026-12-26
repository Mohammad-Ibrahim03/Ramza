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
        env:{...process.env,RAMZA_SESSION_BLOCK:'true',APP_URL:'http://'+host+':'+port}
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
function stop(){for(const child of children) child.kill()}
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
    if(!workers.length){res.writeHead(503);return res.end()}
    const min=Math.min(...workers.map(w=>w.active));
    while(workers[cursor].active!==min) cursor=(cursor+1)%workers.length;
    const worker=workers[cursor];
    cursor=(cursor+1)%workers.length;
    worker.active++;
    const headers={...req.headers,connection:'close'};
    for(const name of ['proxy-authorization','proxy-connection','upgrade','keep-alive','expect']) delete headers[name];
    const upstream=http.request({host,port:worker.target,path:req.url,method:req.method,headers,agent:false},reply=>{
        const out={...reply.headers};
        delete out.connection;
        delete out['keep-alive'];
        if(testing) out['x-qa-worker']=String(worker.index);
        res.writeHead(reply.statusCode,out);
        reply.on('aborted',()=>res.destroy());
        reply.pipe(res);
    });
    upstream.once('close',()=>worker.active--);
    upstream.once('error',()=>{
        if(res.headersSent) return res.destroy();
        res.writeHead(502);res.end();
    });
    res.once('close',()=>{if(!res.writableFinished) upstream.destroy()});
    req.pipe(upstream); // No retries, especially for payment and upload requests.
});
(async()=>{
    await listen(server,port);
    workers.push(...await Promise.all([1,2,3,4].map(startWorker)));
    console.log('RAMZA | 4 PHP workers | http://'+host+':'+port+' | Ctrl+C to stop');
    if(process.send)process.send('ready');
})().catch(e=>{console.error(e.message);process.exit(1)});
