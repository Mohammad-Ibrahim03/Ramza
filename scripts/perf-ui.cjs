const {chromium}=require('../storage/browser-check/node_modules/playwright-core');
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({channel:'chrome'});
 try{
 const page=await browser.newPage();
 const errors=[];
 page.on('pageerror',error=>errors.push(error.message));
 await page.route('http://ramza.test/**',route=>route.fulfill({contentType:'text/html',body:`
 <section data-member-gallery="work" data-page="1" data-more="1"><div data-samples><b>A</b></div>
 <button data-open-dialog>Open</button><dialog><div data-results></div><div data-loading></div><button data-next>Next</button></dialog></section>
 <details data-notification-menu><summary></summary><span data-unread-notifications></span><button data-mark-notifications></button>
 <div data-live-notifications><ul><li id="nav-notification-1"><strong>Old</strong></li></ul></div></details>
 <div data-thread-list><div data-chat-thread="abc" data-pair-threads="abc" data-preview-id="0"><span data-thread-count></span><span data-thread-preview></span></div></div>
 <a data-directory-style="/css/talent-directory.css" href="/talent">Talent</a>`}));
 await page.goto('http://ramza.test/');
 await page.evaluate(()=>{
 window.old=document.querySelector('li');
 window.fetch=async(url,{signal})=>{
 if(String(url).includes('work=')){
 if(!window.started){window.started=true;return new Promise((_,reject)=>signal.addEventListener('abort',()=>{window.cancelled=true;reject(Error('cancel'))}))}
 return Response.json({html:'<b>B</b>',next:null});
 }
 return Response.json({notification_revision:'2',unread:1,threads:{abc:2},previews:{abc:{id:3,text:'hello',timestamp:new Date().toISOString()}},notification_list:'<ul><li id="nav-notification-2">New</li><li id="nav-notification-1"><strong>Old</strong></li></ul>'});
 };
 document.querySelector('button').onclick=()=>document.querySelector('dialog').showModal();
 });
 await page.addScriptTag({path:'public/js/member-gallery.js'});
 await page.click('button');
 await page.waitForSelector('[data-loading][aria-busy]');
 await page.evaluate(()=>document.querySelector('dialog').close());
 await page.waitForFunction(()=>window.cancelled);
 await page.click('button');
 await page.waitForFunction(()=>document.querySelector('[data-results]').textContent==='AB');
 await page.evaluate(()=>document.querySelector('dialog').close());
 await page.evaluate(code=>{
 const script=document.createElement('script');script.dataset.inboxUrl='http://ramza.test/inbox';script.text=code;document.head.append(script);
 document.dispatchEvent(new Event('visibilitychange'));
 },require('fs').readFileSync('public/js/inbox-updates.js','utf8'));
 await page.waitForFunction(()=>document.querySelector('[data-thread-count]').textContent==='2',null,{timeout:2000});
 assert(await page.evaluate(()=>old===document.querySelector('li:last-child')&&document.querySelectorAll('li').length===2));
 await page.addScriptTag({path:'public/js/interface.js'});
 await page.hover('a');await page.waitForTimeout(250);await page.focus('a');await page.waitForTimeout(250);
 assert.equal(await page.locator('link[rel=prefetch]').count(),1);
 assert.deepEqual(errors,[]);
 console.log('Gallery abort/reopen, notification identity, unread badge and deduplicated hover passed');
 }finally{await browser.close()}
})();
