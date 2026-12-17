'use strict';
(()=>{
 const $=s=>document.querySelector(s), deck=$('.deck'),audio=deck.querySelector('audio');
 const shelf=window.lvShelf,playlists=new Map(),root='/LibriVox/';
 let queue=[],index=-1,id='',book='',art='',resume=0,objectURL='',request,lastSave=-1;
 const clock=n=>Number.isFinite(n)?[Math.floor(n/3600)||null,Math.floor(n/60)%60,Math.floor(n)%60].filter(v=>v!==null).map((v,i)=>i?String(v).padStart(2,'0'):v).join(':'):'–:––';
 const current=()=>queue[index];
 const number=()=>Number(current()?.number)||index+1;
 function save(){
   if(!current()||audio.error||!audio.currentSrc||resume>0||audio.readyState<1)return;
   shelf.remember(id,book,number(),audio.ended?0:audio.currentTime);
 }
 function spacing(){
   const px=deck.hidden?0:Math.ceil(deck.offsetHeight+32);
   document.documentElement.style.setProperty('--player-space',px+'px');
 }
 if(window.ResizeObserver)new ResizeObserver(spacing).observe(deck);
 window.addEventListener('resize',spacing);
 function time(){
   const duration=Number.isFinite(audio.duration)?audio.duration:0;
   $('#seek').max=duration||1;
   $('#seek').disabled=!duration;
   $('#seek').value=audio.currentTime;
   $('#elapsed').textContent=clock(audio.currentTime);
   $('#duration').textContent=clock(audio.duration);
   $('#seek').setAttribute('aria-valuetext',clock(audio.currentTime)+' of '+clock(audio.duration));
 }
 function paint(){
   const active=current(),playing=active&&!audio.paused&&!audio.ended;
   $('#previous').disabled=index<=0;
   $('#nextTrack').disabled=!active||index===queue.length-1;
   $('#toggle').disabled=!active;
   const shown=$('[data-current-book]')?.dataset.currentBook;
   for(const btn of document.querySelectorAll('#toggle,.rowplay,[data-book],[data-offline]')){
     const match=!!active&&(btn.id==='toggle'||(btn.dataset.book===id)||
       (btn.matches('.rowplay')&&shown===id&&+btn.dataset.number===number())||
       (btn.dataset.offline===id&&+btn.dataset.number===number()));
     const on=!!(match&&playing);
     btn.classList.toggle('on',on);
     btn.closest('.row')?.classList.toggle('current',match);
     btn.querySelector('use')?.setAttribute('href',on?'#pause':'#play');
     if(btn.id==='toggle')btn.textContent=on?'Ⅱ':'▶';
     if(btn.dataset.book&&btn.closest('#bookmarks'))btn.textContent=on?'Pause':'Resume';
     if(btn.dataset.offline)btn.firstChild.textContent=(on?'Ⅱ ':'▶ ')+btn.dataset.name;
     btn.setAttribute('aria-label',(on?'Pause ':'Play ')+(btn.dataset.name||current()?.name||'chapter'));
   }
   if('mediaSession' in navigator)navigator.mediaSession.playbackState=!active?'none':playing?'playing':'paused';
   spacing();
 }
 function play(){
   if(!current())return;
   audio.play().catch(err=>{if(err.name!=='AbortError')$('#position').textContent='Press play to retry'});
 }
 function flip(){audio.paused?play():audio.pause()}
 function unload(){
   save();audio.pause();audio.removeAttribute('src');audio.load();
   if(objectURL)URL.revokeObjectURL(objectURL);
   objectURL='';resume=0;lastSave=-1;index=-1;
 }
 function select(n,start=true,offset=0){
   const track=queue[n];if(!track)return;
   unload();index=n;resume=offset;
   audio.src=track.blob?(objectURL=URL.createObjectURL(track.blob)):track.url;
   $('#now').textContent=track.name;
   $('#position').textContent='Chapter '+number()+' of '+(track.total||queue.length);
   $('#playingBook').textContent=book;
   $('#playingBook').href=root+'?book='+id;
   if('mediaSession' in navigator&&window.MediaMetadata){
     try{navigator.mediaSession.metadata=new MediaMetadata({title:track.name,album:book,artist:'LibriVox',artwork:[{src:art||root+'app-icons/icon-512.png'}]})}catch{}
   }
   deck.hidden=false;document.body.classList.add('hasDeck');
   if(start)play();
   time();paint();
 }
 function start(bookId,name,tracks,chapter,cover){
   if(!tracks.length)return;
   request?.abort();unload();queue=tracks;id=String(bookId);book=name;art=cover||'';
   const saved=shelf.read(id);
   const n=Math.max(0,queue.findIndex(t=>Number(t.number)===Number(chapter??saved.chapter)));
   select(n,true,+saved.chapter===+tracks[n].number?Number(saved.seconds)||0:0);
 }
 function close(){
   request?.abort();unload();id='';queue=[];deck.hidden=true;document.body.classList.remove('hasDeck');
   if('mediaSession' in navigator)navigator.mediaSession.metadata=null;
   paint();
 }
 function rememberList(key,tracks){
   playlists.set(key,tracks);
   if(playlists.size>12)playlists.delete(playlists.keys().next().value);
 }
 async function quick(btn){
   request?.abort();
   const key=btn.dataset.book;
   if(!/^\d+$/.test(key))return;
   if(key===id&&current()&&!current().blob)return flip();
   const pending=request=new AbortController();
   const cover=btn.closest('article,.spot')?.querySelector('img');
   const img=cover?.currentSrc||cover?.src;
   try{
     let tracks=playlists.get(key);
     if(!tracks){
       const r=await fetch(root+'?playlist=1&book='+key,{signal:pending.signal});
       if(!r.ok)throw Error();
       tracks=(await r.json()).filter(t=>t.url);
       if(!tracks.length)throw Error();
       rememberList(key,tracks);
     }
     if(!pending.signal.aborted)start(key,btn.dataset.name,tracks,null,img);
   }catch{if(!pending.signal.aborted)shelf.notice('Could not load this recording. Try again.')}
 }
 document.addEventListener('click',event=>{
   const btn=event.target.closest('[data-book],.rowplay');
   if(!btn)return;
   if(btn.dataset.book)return quick(btn);
   request?.abort();
   const detail=$('[data-current-book]'),key=detail.dataset.currentBook;
   if(key===id&&current()&&+btn.dataset.number===number())return flip();
   const tracks=Array.from(document.querySelectorAll('.rowplay:not(:disabled)'),b=>({...b.dataset}));
   rememberList(key,tracks);
   start(key,detail.querySelector('h1').textContent,tracks,btn.dataset.number,detail.querySelector('img').currentSrc||detail.querySelector('img').src);
 });
 $('#toggle').onclick=flip;
 $('#previous').onclick=()=>select(index-1);
 $('#nextTrack').onclick=()=>select(index+1);
 $('#dismiss').onclick=close;
 $('#seek').oninput=e=>{audio.currentTime=Number(e.target.value);time()};
 $('#volume').oninput=e=>{audio.volume=Number(e.target.value)};
 $('#speed').onchange=e=>{audio.defaultPlaybackRate=audio.playbackRate=Number(e.target.value)};
 audio.addEventListener('loadedmetadata',()=>{
   if(resume>0&&resume<audio.duration)audio.currentTime=resume;
   resume=0;time();
 });
 audio.addEventListener('timeupdate',()=>{
   time();const step=Math.floor(audio.currentTime/5);
   if(step!==lastSave){lastSave=step;save()}
 });
 for(const event of ['play','pause','ended'])audio.addEventListener(event,paint);
 for(const event of ['pause','seeked'])audio.addEventListener(event,save);
 audio.addEventListener('ended',()=>{save();select(index+1)});
 audio.addEventListener('error',()=>{if(current())$('#position').textContent='Audio unavailable · try another chapter'});
 window.addEventListener('pagehide',save);
 document.addEventListener('visibilitychange',()=>{if(document.hidden)save()});
 if('mediaSession' in navigator){
   const actions={play,pause:()=>audio.pause(),nexttrack:$('#nextTrack').onclick,previoustrack:$('#previous').onclick,
     seekto:e=>audio.currentTime=e.seekTime,seekbackward:e=>audio.currentTime=Math.max(0,audio.currentTime-(e.seekOffset||10)),
     seekforward:e=>audio.currentTime=Math.min(audio.duration,audio.currentTime+(e.seekOffset||10))};
   for(const [action,fn] of Object.entries(actions))try{navigator.mediaSession.setActionHandler(action,fn)}catch{}
 }
 document.addEventListener('click',event=>{if(!event.target.closest('.sound'))$('.sound').open=false});
 document.addEventListener('keydown',event=>{if(event.key==='Escape')$('.sound').open=false});
 window.lvPlayer={paint,save,close,active:()=>!!current(),remove:key=>{if(current()?.key===key)close()},
   offline(file,files){
     if(current()?.key===file.key)return flip();
     start(file.id,file.name,files.filter(f=>f.id===file.id).map(f=>({...f,name:f.title})),file.number);
   }};
 paint();
})();
