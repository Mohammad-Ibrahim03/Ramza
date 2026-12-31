'use strict';
const path = require('node:path');
const fs = require('node:fs');
const {spawn,execFileSync} = require('node:child_process');
const {randomBytes} = require('node:crypto');
const net = require('node:net');
const root = path.resolve('storage/app/private/octane-local');
const delay = n => new Promise(resolve=>setTimeout(resolve,n));
const host='127.0.0.1';

async function vacant(){
    const socket=net.createServer();
    await new Promise((ok,fail)=>socket.once('error',fail).listen(0,host,ok));
    const port=socket.address().port;
    await new Promise(ok=>socket.close(ok));
    return port;
}
async function ready(child,port){
    for(let attempt=0;attempt<150;attempt++){
        if(child.exitCode!==null) throw Error('Local service stopped during startup');
        if(await new Promise(ok=>{
            const socket=net.connect(port,host,()=>{socket.destroy();ok(true)});
            socket.once('error',()=>ok(false));
        }))return;
        await delay(100);
    }
    throw Error('Timed out starting local service');
}
module.exports=async function start({port,php,extensions,children,testing}){
    const service=(exe,args,opts={})=>{
        const p=spawn(exe,args,{windowsHide:true,stdio:['ignore','ignore','inherit'],...opts});
        children.push(p);
        p.once('exit',()=>{if(!p.killed)process.exit(1)});
        return p;
    };
    const cache=path.join(root,'pool-'+port);
    fs.mkdirSync(cache,{recursive:true});
    const redisPort=await vacant(), password=randomBytes(32).toString('hex');
    const redis=service(path.join(root,'redis/redis-server.exe'),['-'],{cwd:path.join(root,'redis'),stdio:['pipe','ignore','inherit']});
    redis.stdin.end(['bind 127.0.0.1','protected-mode yes','port '+redisPort,'requirepass '+password,'save ""','appendonly no','maxmemory 128mb','maxmemory-policy noeviction',''].join('\n'));
    await ready(redis,redisPort);
    Object.assign(process.env,{
        APP_URL:'http://'+host+':'+port,APP_DEBUG:'false',APP_BASE_PATH:process.cwd(),
        COMPOSER_VENDOR_DIR:path.join(root,'vendor'),RAMZA_LOCAL_OCTANE:'1',
        APP_PACKAGES_CACHE:path.relative(process.cwd(),path.join(cache,'packages.php')),APP_SERVICES_CACHE:path.relative(process.cwd(),path.join(cache,'services.php')),
        REDIS_HOST:host,REDIS_PORT:String(redisPort),REDIS_PASSWORD:password,REDIS_CLIENT:'phpredis',
        REDIS_FAST_FAIL:'true',CACHE_LIMITER_STORE:'redis',SESSION_BLOCK_STORE:'redis',RAMZA_SESSION_BLOCK:'true',
        SESSION_DRIVER:'database',CACHE_STORE:'database',QUEUE_CONNECTION:'database',DB_QUEUE_RETRY_AFTER:'480'
    });
    const mods=execFileSync(php,['-m'],{encoding:'utf8',windowsHide:true}).toLowerCase().split(/\s+/);
    const flags=['-d','variables_order=EGPCS'];
    if(!mods.includes('redis')) flags.push('-d','extension='+path.join(root,'php_redis.dll'));
    if(!mods.includes('sockets')) flags.push('-d','extension=sockets');
    extensions.push(...flags);
    execFileSync(php,[...flags,'artisan','--version'],{windowsHide:true});
    const target=await vacant();
    const args=[php,...extensions.map(s=>s.replace(root,'storage/app/private/octane-local')),'-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-d','opcache.revalidate_freq=0','-d','opcache.cache_id=ramza'+port,'storage/app/private/octane-local/vendor/laravel/octane/bin/roadrunner-worker'];
    const command=args.map(s=>/\s/.test(s)?'"'+s.replaceAll('\\','/')+'"':s.replaceAll('\\','/')).join(' ');
    const config=path.join(cache,'rr.yaml');
    fs.writeFileSync(config,['version: "3"','server:','  command: '+JSON.stringify(command),'  relay: pipes','http:','  address: '+host+':'+target,'  pool:','    num_workers: 8','    max_jobs: 500','logs:','  level: error',''].join('\n'));
    const rr=service(path.join(root,'rr.exe'),['serve','-w',process.cwd(),'-c',config],{env:{...process.env,LARAVEL_OCTANE:'1'}});
    await ready(rr,target);
    return {target,background(){
        if(testing)return;
        const exists=execFileSync('pwsh',['-NoProfile','-Command', "Get-CimInstance Win32_Process -Filter \"Name='php.exe'\" | Where-Object {$_.CommandLine -match 'artisan.?\\s+schedule:work'} | Measure-Object | Select-Object -ExpandProperty Count"],{encoding:'utf8',windowsHide:true});
        if(Number(exists.trim())===0)service(php,[...flags,'artisan','schedule:work']);
        else console.log('RAMZA | existing scheduler detected');
        service(php,[...flags,'artisan','queue:work','database','--queue=default','--sleep=1','--tries=1','--timeout=60']);
    }};
};
