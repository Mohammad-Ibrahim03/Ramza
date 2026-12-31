// Local read-only Chrome smoke check. Use an isolated server and storage/browser-check/playwright-core.
const {chromium}=require('../storage/browser-check/node_modules/playwright-core');
const fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try{
 const rows=[];
 for(const width of [390,1366])for(let run=0;run<5;run++){
 const context=await browser.newContext({viewport:{width,height:850},reducedMotion:'reduce',serviceWorkers:'block'});
 const page=await context.newPage();
 const errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 page.on('response',r=>{if(r.status()>=400)errors.push(r.status()+' '+r.url())});
 const cdp=await context.newCDPSession(page);
 await cdp.send('Network.enable');
 await cdp.send('Network.setBlockedURLs',{urls:['*googleapis.com*','*gstatic.com*','*/impression*','*/analytics*']});
 for(const state of ['cold','warm']){
 const response=await page.goto('http://127.0.0.1:8419/',{waitUntil:'load'});
 await page.waitForTimeout(500);
 const metrics=await page.evaluate(()=>{
 const n=performance.getEntriesByType('navigation')[0];
 const files=performance.getEntriesByType('resource').filter(r=>/\.(js|css)(\?|$)/.test(r.name));
 return {ttfb:Math.round(n.responseStart),load:Math.round(n.loadEventEnd),fcp:Math.round(performance.getEntriesByName('first-contentful-paint')[0]?.startTime||0),bytes:files.reduce((s,r)=>s+r.transferSize,0),network:files.filter(r=>r.transferSize).length,overflow:document.documentElement.scrollWidth>innerWidth+1};
 });
 rows.push({width,state,run,...metrics});
 if(!response.ok()||errors.length||metrics.overflow||!metrics.fcp||!metrics.bytes && state==='cold')throw Error(JSON.stringify([response.status(),errors,metrics]));
 }
 await context.close();
 }
 fs.writeFileSync('docs/perf-'+process.argv[2]+'.json',JSON.stringify(rows,null,2));
 for(const w of [390,1366])for(const s of ['cold','warm'])console.log(w,s,...['ttfb','load','fcp','bytes','network'].map(k=>rows.filter(r=>r.width===w&&r.state===s).map(r=>r[k]).sort((a,b)=>a-b)[2]));
 }finally{await browser.close()}
})()
