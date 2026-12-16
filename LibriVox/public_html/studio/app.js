'use strict';
(()=>{
const root='/LibriVox/', prefix='lv-shelf-v1:';
const $=s=>document.querySelector(s);
const link=(name,url)=>{const a=document.createElement('a');a.textContent=name;a.href=url;return a};
function button(name,run){const b=document.createElement('button');b.type='button';b.textContent=name;b.onclick=run;return b}
let timeout;
function notice(text){
 let bar=$('#lvNotice');
 if(!bar){bar=document.createElement('div');bar.id='lvNotice';bar.setAttribute('role','status');document.body.append(bar)}
 bar.textContent=text;bar.hidden=false;clearTimeout(timeout);timeout=setTimeout(()=>bar.hidden=true,5500);
}
let installEvent;
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();installEvent=e});
window.addEventListener('appinstalled',()=>{installEvent=null;if($('#installApp'))$('#installApp').hidden=true;notice('App installed')});
if('serviceWorker' in navigator && isSecureContext) window.addEventListener('load',()=>{
 navigator.serviceWorker.register(root+'lv-worker.js',{scope:root,updateViaCache:'none'}).then(reg=>{
   let accepted=false;
   function offer(){
     if(!reg.waiting||!navigator.serviceWorker.controller||$('#lvUpdate'))return;
     const b=button('Update app & reload',()=>{if(reg.waiting){accepted=true;reg.waiting.postMessage('activate')}else b.remove()});
     b.id='lvUpdate';document.body.append(b);
   }
   navigator.serviceWorker.addEventListener('controllerchange',()=>{if(accepted)location.reload()});
   reg.addEventListener('updatefound',()=>{const w=reg.installing;w?.addEventListener('statechange',()=>{if(w.state==='installed')setTimeout(offer,300)})});
   offer();
 }).catch(()=>notice('Offline mode is unavailable. You can still listen online.'));
},{once:true});
const valid=id=>/^\d+$/.test(id);
function read(id){try{return JSON.parse(localStorage.getItem(prefix+id))||{}}catch{return {}}}
function write(id,change){
 if(!valid(id))return;
 const record={...read(id),...change,id,updated:Date.now()};
 try{localStorage.setItem(prefix+id,JSON.stringify(record));return true}catch{return false}
}
function remember(id,name,chapter,seconds){
 if(valid(id)&&Number.isFinite(seconds))write(id,{name,chapter,seconds});
}
function openDB(){
 return new Promise((ok,fail)=>{
  const req=indexedDB.open('lv-audio-v1',1);
  req.onupgradeneeded=()=>req.result.createObjectStore('chapters',{keyPath:'key'});
  req.onerror=()=>fail(req.error);
  req.onsuccess=()=>ok(req.result);
 });
}
async function data(method,arg){
 const db=await openDB();
 try{
  return await new Promise((ok,fail)=>{
   const tx=db.transaction('chapters',method==='get'||method==='getAll'?'readonly':'readwrite');
   const result=tx.objectStore('chapters')[method](arg);
   tx.oncomplete=()=>ok(result.result);
   tx.onabort=()=>fail(tx.error);
  });
 }finally{db.close()}
}
function fileKey(id,number){return id+'/'+number}
window.lvShelf={remember,read,notice};
const jobs=new Map();
window.lvPage=function(signal){
const shelf=$('#shelf');
const install=$('#installApp');
if(install){
 const inApp=matchMedia('(display-mode: standalone)').matches||navigator.standalone;
 install.hidden=!!inApp||!isSecureContext;


 install.onclick=async()=>{
   if(!installEvent){$('#installHelp').showModal();return}
   const request=installEvent;installEvent=null;
   await request.prompt();
   if((await request.userChoice).outcome==='accepted')install.hidden=true;
 };
}
const detail=$('[data-current-book]'),save=$('#saveBook');
if(new URLSearchParams(location.search).has('find'))$('#query')?.focus();
if(detail&&save){
 const id=detail.dataset.currentBook,name=detail.querySelector('h1').textContent;
 function paint(){const isSaved=!!read(id).saved;save.textContent=isSaved?'✓ Saved to shelf':'+ Save book';save.setAttribute('aria-pressed',String(isSaved))}
 save.onclick=()=>{
   const current=read(id);
   if(current.saved&&!current.chapter){try{localStorage.removeItem(prefix+id)}catch{return notice('Storage unavailable')}}
   else if(!write(id,{name,saved:!current.saved}))return notice('Storage unavailable');
   paint();notice(read(id).saved?'Book saved on My shelf':'Bookmark removed');
 };
 paint();
}
for(const btn of document.querySelectorAll('.downloadLocal')){
 btn.onclick=async()=>{
   if(!navigator.serviceWorker?.controller){notice('Wait for the app to finish setting up, then retry.');return}
   const id=detail.dataset.currentBook,key=fileKey(id,btn.dataset.number);
   if(jobs.has(key)){jobs.get(key).abort();return}
   if(jobs.size)return notice('Finish or cancel the current download first.');
   const total=document.querySelectorAll('.rowplay').length;
   const job=new AbortController();jobs.set(key,job);
   const old=btn.textContent;btn.textContent='Cancel download';
   const status=document.createElement('button');
   status.className='download-status';status.onclick=()=>job.abort();
   document.body.append(status);
   const progress=n=>{status.textContent='Saving chapter '+btn.dataset.number+' · '+n+' · Cancel'};
   progress('Starting');
   try{
    if(await data('get',key)){notice('Already saved. Open My shelf to listen.');return}
    const url=new URL(btn.dataset.file);
    if(url.protocol!=='https:'||!/(^|\.)archive\.org$/.test(url.hostname))throw Error();
    const res=await fetch(url,{signal:job.signal,credentials:'omit',cache:'no-store',referrerPolicy:'no-referrer'});
    if(res.status!==200||!/^audio\/|^application\/octet-stream/i.test(res.headers.get('content-type')||''))throw Error();
    let blob;
    if(res.body){
      const reader=res.body.getReader(),parts=[],size=Number(res.headers.get('content-length'));
      let bytes=0;
      while(true){
        const chunk=await reader.read();if(chunk.done)break;
        parts.push(chunk.value);bytes+=chunk.value.byteLength;
        progress(size?Math.floor(100*bytes/size)+'%':(bytes/1048576).toFixed(1)+' MB');
      }
      blob=new Blob(parts,{type:res.headers.get('content-type')});
    }else blob=await res.blob();
    if(job.signal.aborted)return;
    status.remove();btn.disabled=true;
    if(!blob.size || (res.headers.get('content-length') && blob.size!==Number(res.headers.get('content-length'))))throw Error();
    const name=detail.querySelector('h1').textContent;
    await data('put',{key,id,name,title:btn.dataset.title,number:btn.dataset.number,total,blob});
    window.dispatchEvent(new Event('lv-download'));notice('Chapter saved. Listen offline from My shelf.');
    btn.closest('details').open=false;
   }catch{notice(job.signal.aborted?'Download cancelled.':'Could not save this chapter. Check your connection and free space, or use the MP3 link.')}
   finally{jobs.delete(key);status.remove();btn.disabled=false;btn.textContent=old}
 };
}
if(!shelf)return;
function status(){$('#offline').hidden=navigator.onLine&&location.pathname===root+'shelf.html'}
status();
 const refresh=()=>{status();bookmarks();window.lvPlayer.paint()};
 window.addEventListener('online',refresh,{signal});window.addEventListener('offline',refresh,{signal});
function bookmarks(){
 const box=$('#bookmarks');box.replaceChildren();const records=[];
 try{for(let i=0;i<localStorage.length;i++){
  const key=localStorage.key(i);
  if(!key.startsWith(prefix))continue;
  const rec=read(key.slice(prefix.length));
  if(valid(rec.id))records.push(rec);
 }}catch{box.textContent='Browser storage is unavailable.';return}
 records.sort((a,b)=>b.updated-a.updated);
 for(const rec of records){
   const row=document.createElement('div');row.className='shelfrow';
   const a=link(rec.name,root+'?book='+rec.id);
   const note=document.createElement('small');
   note.textContent=rec.chapter?'Chapter '+rec.chapter+' · '+clock(rec.seconds):'Saved book';
   a.append(note);
   row.append(a);
   if(rec.chapter&&navigator.onLine){
     const resume=button('Resume',()=>{});
     resume.dataset.book=rec.id;resume.dataset.name=rec.name;
     row.append(resume);
   }
   row.append(button('Forget',()=>{localStorage.removeItem(prefix+rec.id);bookmarks()}));
   box.append(row);
 }
 if(!records.length)box.textContent='Save a book or play a chapter to see it here.';
}
function clock(value){return Math.floor(value/60)+':'+String(Math.floor(value%60)).padStart(2,'0')}
bookmarks();
async function offline(){
 const box=$('#downloads');box.replaceChildren();
 const files=await data('getAll');if(signal.aborted)return;
 files.sort((a,b)=>a.name.localeCompare(b.name)||a.number-b.number);
 const total=files.reduce((n,item)=>n+item.blob.size,0);
 $('#usage').textContent=files.length?(total/1048576).toFixed(1)+' MB on this device':'Open a book and choose MP3 → Save offline to download a chapter.';
 for(const file of files){
   const row=document.createElement('div');row.className='shelfrow';
   const play=button('',()=>window.lvPlayer.offline(file,files));
   play.append(document.createTextNode('▶ '+file.title));
   play.dataset.offline=file.id;play.dataset.name=file.title;play.dataset.number=file.number;
   const note=document.createElement('small');note.textContent=file.name+' · '+(file.blob.size/1048576).toFixed(1)+' MB';play.append(note);
   const remove=button('Remove',async()=>{
     window.lvPlayer.remove(file.key);
     await data('delete',file.key);await offline();
   });
   row.append(play,remove);box.append(row);
 }
 window.lvPlayer.paint();
}
window.addEventListener('lv-download',offline,{signal});
offline().catch(()=>{if(!signal.aborted)$('#usage').textContent='Offline storage is unavailable.'});
};
})();
