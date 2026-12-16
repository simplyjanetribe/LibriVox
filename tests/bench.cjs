require('fs').mkdirSync('test-output',{recursive:true});
const {chromium}=require('playwright-core');
const fs=require('fs');
(async()=>{
const browser=await chromium.launch({executablePath:process.env.CHROME_PATH,headless:true});
try{
 const samples=[[],[]];
 for(let i=0;i<8;i++)for(const j of i%2?[1,0]:[0,1]){
 const c=await browser.newContext({viewport:{width:1440,height:1000},serviceWorkers:'block',colorScheme:'light'});
 const p=await c.newPage();let req=0,failed=0;
 await c.route('**/*',r=>{if(new URL(r.request().url()).hostname!=='127.0.0.1')return r.abort();req++;return r.continue()});
 p.on('response',r=>{if(r.status()>=400)failed++});
 await p.addInitScript(()=>{
 window.metrics={lcp:0,cls:0};
 new PerformanceObserver(l=>{for(const e of l.getEntries())metrics.lcp=e.startTime}).observe({type:'largest-contentful-paint',buffered:true});
 new PerformanceObserver(l=>{for(const e of l.getEntries())if(!e.hadRecentInput)metrics.cls+=e.value}).observe({type:'layout-shift',buffered:true});
 });
 await p.goto(j?(process.env.LV_TEST_URL||'http://127.0.0.1:18743/LibriVox/')+'?book=10389':(process.env.LV_REFERENCE_URL||'http://127.0.0.1:18741/10389'),{timeout:60000});
 await p.waitForTimeout(750);
 const row=await p.evaluate(()=>{
 const n=performance.getEntriesByType('navigation')[0];
 return {title:document.title,ttfb:n.responseStart,load:n.loadEventEnd,...metrics,bytes:[n,...performance.getEntriesByType('resource')].reduce((a,r)=>a+r.transferSize,0)}
 });
 console.log(j,row.title,req,failed);
 if(i>0)samples[j].push({...row,req,failed});
 if(i===1)await p.screenshot({path:'test-output/'+(j?'updated':'baseline')+'-book.png'});
 await c.close();
 }
 fs.writeFileSync('test-output/bench.json',JSON.stringify(samples));
 for(const set of samples)console.log(Object.fromEntries(['ttfb','load','lcp','cls','bytes','req','failed'].map(k=>[k,set.map(row=>row[k]).sort((a,b)=>a-b)[3]])));
}finally{await browser.close()}
})();
