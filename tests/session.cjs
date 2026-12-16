require('fs').mkdirSync('test-output',{recursive:true});
const {chromium}=require('playwright-core');
const assert=require('node:assert'),fs=require('fs'),base=(process.env.LV_TEST_URL||'http://127.0.0.1:18743/LibriVox/'),out='test-output/';
const wav=Buffer.alloc(44+8000*120,128);
wav.write('RIFF');wav.writeUInt32LE(wav.length-8,4);wav.write('WAVEfmt ',8);wav.writeUInt32LE(16,16);wav.writeUInt16LE(1,20);wav.writeUInt16LE(1,22);wav.writeUInt32LE(8000,24);wav.writeUInt32LE(8000,28);wav.writeUInt16LE(1,32);wav.writeUInt16LE(8,34);wav.write('data',36);wav.writeUInt32LE(wav.length-44,40);
(async()=>{
const b=await chromium.launch({executablePath:process.env.CHROME_PATH,headless:true});
try{
const c=await b.newContext({viewport:{width:1440,height:1000},colorScheme:'light'}),p=await c.newPage();
p.setDefaultTimeout(20000);
let docs=0,lists=0,media=0,errors=[];
p.on('pageerror',e=>{errors.push(e.message);console.log('ERROR',e.message)});
p.on('request',r=>{if(r.isNavigationRequest())docs++;if(r.url().includes('playlist='))lists++;if(r.resourceType()==='media')media++});
p.on('console',m=>{if(m.type()==='error'&&!m.text().includes('Failed to load'))console.log(m.text().slice(0,140))});
await c.route(/https:\/\/.*archive\.org\//,r=>{
 if(!r.request().url().toLowerCase().includes('.mp3'))return r.abort();
 const partial=r.request().headers()['range'];
 return r.fulfill({status:partial?206:200,headers:{'Access-Control-Allow-Origin':'*','Accept-Ranges':'bytes',...(partial?{'Content-Range':'bytes 0-'+(wav.length-1)+'/'+wav.length}:{})},contentType:'audio/wav',body:wav});
});
await p.goto(base,{waitUntil:'domcontentloaded'});
await p.waitForFunction(()=>navigator.serviceWorker.controller);
await p.evaluate(()=>window.initial=document.querySelector('audio'));
const ready=()=>p.waitForFunction(()=>!document.body.hasAttribute('aria-busy'));
const snap=async name=>p.screenshot({path:out+name+'.png'});
for(const w of [1440,1080,850,720,390,360]){
 await p.setViewportSize({width:w,height:900});
 const rows=await p.evaluate(()=>['.zip','.peek summary','button[data-book]'].map(sel=>new Set([...document.querySelectorAll('.release '+sel)].map(el=>Math.round(el.getBoundingClientRect().x))).size));
 console.log(w,rows);assert(rows.every(n=>n===1));
 assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
}
await p.setViewportSize({width:1440,height:1000});
await p.locator('.fresh').evaluate(el=>el.scrollIntoView());await snap('aligned-actions');await p.evaluate(()=>scrollTo(0,0));
assert.equal(media,0);
const start=Date.now();
for(let i=0;i<5;i++){
 const card=p.locator('.card').nth(i);await card.locator('summary').evaluate(el=>el.click());
 await card.locator('.quick').evaluate(el=>el.click());await p.waitForFunction(n=>document.querySelector('#playingBook').href.endsWith('='+document.querySelectorAll('.quick')[n].dataset.book)&&!initial.paused&&initial.readyState>=2,i);
}
console.log('5 samples',docs,lists,media);
await p.evaluate(()=>initial.currentTime=12.75);
await p.waitForTimeout(250);await snap('inline-catalog');
const check=async()=>{
 const state=await p.evaluate(()=>[document.querySelector('audio')===window.initial,document.querySelectorAll('audio').length,window.initial?.currentTime,window.initial?.paused,location.search]);
 console.log(state);assert(state[0]&&state[1]===1&&state[2]>12&&!state[3]);
};
async function route(path){
 await p.evaluate(href=>{const a=document.createElement('a');a.href=href;document.body.append(a);a.click();a.remove()},base+path);
 await ready();await check();assert.equal(p.url(),base+path);
}
await route('?browse=author');await p.locator('.name-index a').first().click();await ready();await check();
await route('?reader=10189');
await p.goBack();await ready();await check();
await p.goForward();await ready();await check();
await route('');
console.log('session',Date.now()-start,docs,lists,media,await p.evaluate(()=>performance.getEntriesByType('resource').filter(e=>e.initiatorType==='fetch').map(x=>x.encodedBodySize)));
for(const path of ['?q=dog','?browse=genre','?browse=genre&entry=1','?browse=language','?shelf=recent','?blog=all','?info=about-librivox','shelf.html','?book=10389'])await route(path);
await p.setViewportSize({width:375,height:720});
await p.evaluate(()=>scrollTo(0,document.body.scrollHeight));await p.waitForTimeout(300);
assert(await p.evaluate(()=>document.querySelector('footer').getBoundingClientRect().bottom<=document.querySelector('.deck').getBoundingClientRect().top+1));
await p.locator('.downloadLocal').first().evaluate(el=>el.click());
await p.waitForFunction(()=>document.querySelector('#lvNotice')?.textContent.includes('Chapter saved'));
await route('shelf.html');await p.waitForSelector('#downloads button');
await c.setOffline(true);await p.click('#downloads button');await p.waitForFunction(()=>initial.src.startsWith('blob:')&&!initial.paused&&initial.currentTime>0);
await p.click('#dismiss');assert(await p.locator('.deck').isHidden());
console.log('offline playback, close and spacing passed',errors);assert.equal(errors.length,0);
}finally{await b.close()}
})()
