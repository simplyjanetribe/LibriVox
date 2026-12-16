'use strict';
(()=>{
 const root='/LibriVox/',shelf=root+'shelf.html',player=window.lvPlayer;
 let view,request;
 const announce=document.createElement('div');
 announce.setAttribute('role','status');announce.className='sr-only';document.body.append(announce);
 function mount(){
   view=new AbortController();
   window.lvTheme();
   window.lvPage(view.signal);
   if(document.querySelector('#finder'))window.lvCatalog(view.signal);
   player.paint();
 }
 mount();
 if(!window.fetch||!history.pushState)return;
 history.scrollRestoration='manual';
 const positions=new Map();
 const newKey=()=>crypto.randomUUID?.()||String(Date.now()+Math.random());
 let key=history.state?.lv||newKey();
 history.replaceState({lv:key},'',location.href);
 let current=location.href;
 function record(){
   positions.set(key,scrollY);
   if(positions.size>80)positions.delete(positions.keys().next().value);
 }
 function eligible(url){
   return url.origin===location.origin&&[root,shelf].includes(url.pathname)&&!url.hash&&!url.searchParams.has('saveprofile');
 }
 const selectors='meta[property^="og:"],meta[name^="twitter:"],meta[name="description"],link[rel="canonical"]';
 async function visit(url,back){
   request?.abort();
   const next=request=new AbortController();
   const timer=setTimeout(()=>next.abort('timeout'),20000);
   record();
   document.body.setAttribute('aria-busy','true');
   try{
     const res=await fetch(url,{signal:next.signal,headers:{'X-LV-View':'1'}});
     if(!res.ok||res.redirected||!res.headers.get('content-type')?.includes('text/html'))throw Error();
     const doc=new DOMParser().parseFromString(await res.text(),'text/html');
     if(next!==request)return;
     if(doc.querySelector('script[src*="/player.js"]')?.src!==document.querySelector('script[src*="/player.js"]')?.src){
       if(!player.active()){location.assign(url);return}
       window.lvShelf.notice('Update available. Finish listening and reload to get the new version.');return;
     }
     const main=doc.querySelector('main.wrap'),header=doc.querySelector('body>header');
     if(!main||!header||!doc.querySelector('.deck'))throw Error();
     record();
     player.save();
     view.abort();
     key=back?.lv||newKey();
     if(!back)history.pushState({lv:key},'',url);
     current=location.href;
     document.title=doc.title;
     document.querySelector('.sound').open=false;
     document.head.querySelectorAll(selectors).forEach(el=>el.remove());
     document.head.append(...doc.head.querySelectorAll(selectors));
     if(!document.querySelector('body>.symbols')&&doc.querySelector('body>.symbols')){
       document.body.prepend(doc.querySelector('body>.symbols'));
     }
     document.querySelector('body>header').replaceWith(header);
     document.querySelector('main.wrap').replaceWith(main);
     document.body.id=doc.body.id;
     mount();
     main.tabIndex=-1;main.focus({preventScroll:true});
     scrollTo(0,back?positions.get(key)||0:0);
     announce.textContent=document.title;
   }catch(err){
     if(request!==next)return;
     if(back)history.replaceState({lv:key},'',current);
     if(!player.active()&&navigator.onLine&&!back){location.assign(url);return}
     window.lvShelf.notice('Page unavailable. Your current page is still open. Check your connection and try again.');
   }finally{
     clearTimeout(timer);
     if(request===next)document.body.removeAttribute('aria-busy');
   }
 }
 document.addEventListener('click',e=>{
   const link=e.target.closest('a[href]');
   if(!link||e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.altKey||e.shiftKey||link.target||link.hasAttribute('download'))return;
   const url=new URL(link.href);
   if(!eligible(url))return;
   e.preventDefault();visit(url);
 });
 document.addEventListener('submit',e=>{
   if(e.target.id!=='finder'||e.defaultPrevented)return;
   e.preventDefault();visit(new URL(root+'?'+new URLSearchParams(new FormData(e.target)),location.origin));
 });
 window.addEventListener('popstate',e=>{
   if(e.state?.lv&&e.state.lv!==key)visit(new URL(location.href),e.state);
 });
})();
