'use strict';
window.lvCatalog=function(signal){
 const bind=(target,type,handler,options={})=>target.addEventListener(type,handler,{...(options===true?{capture:true}:options),signal});
 signal.addEventListener('abort',()=>{clearTimeout(timer);pending?.abort()});
const form=document.querySelector('#finder'),field=form.q,menu=document.querySelector('header nav details'),list=document.querySelector('#suggestions');
let pending,timer,active=-1;
function closeResults(){
  clearTimeout(timer);
  pending?.abort();
  list.hidden=true;
  active=-1;
  field.setAttribute('aria-expanded','false');
  field.removeAttribute('aria-activedescendant');
}
function update(){
  closeResults();
  const params=new URLSearchParams(new FormData(form));
  if(field.value.trim().length<2)return;
  params.set('suggest','1');
  timer=setTimeout(async()=>{
    const req=pending=new AbortController();
    try{
      const res=await fetch('?'+params,{signal:req.signal});
      if(!res.ok)return;
      const data=await res.json();
      if(req.signal.aborted)return;
      list.replaceChildren();
      for(const [id,name,by,cover,set] of data){
        const a=document.createElement('a'),image=new Image(),label=document.createElement('div'),author=document.createElement('small');
        a.href='?book='+id;
        a.id='match-'+id;
        a.setAttribute('role','option');
        const picture=document.createElement('picture');
        if(set){
          const source=document.createElement('source');
          source.type='image/webp';source.sizes='42px';source.srcset=set;
          picture.append(source);
        }
        picture.append(image);
        image.alt='';image.dataset.cover='';image.src=cover;
        label.textContent=name;author.textContent=by||'Various';
        label.append(author);a.append(picture,label);list.append(a);
      }
      if(!data.length){
        const p=document.createElement('p');
        p.textContent='No matches. Try fewer words or choose All fields.';
        list.append(p);
      }
      list.hidden=false;
      field.setAttribute('aria-expanded','true');
    }catch(err){if(err.name!=='AbortError')closeResults()}
  },350);
}
field.addEventListener('input',update);
form.browse.addEventListener('change',update);
field.addEventListener('keydown',event=>{
  if(list.hidden)return;
  const links=list.querySelectorAll('a');
  if(!links.length)return;
  if(['ArrowDown','ArrowUp'].includes(event.key)){
    event.preventDefault();
    active=event.key==='ArrowDown'?(active+1)%links.length:active<=0?links.length-1:active-1;
    links.forEach((a,i)=>a.setAttribute('aria-selected',String(active===i)));
    field.setAttribute('aria-activedescendant',links[active].id);
    links[active].scrollIntoView({block:'nearest'});
  }else if(event.key==='Enter'&&active>=0){event.preventDefault();links[active].click()}
});
bind(document,'keydown',e=>{if(e.key==='Escape'){closeResults();menu.open=false}});
for(const type of ['click','focusin'])bind(document,type,e=>{
  if(!form.contains(e.target))closeResults();
  if(!menu.contains(e.target))menu.open=false;
});
function fallback(el){
  if(el?.matches?.('img[data-cover]')){
    const source=el.closest('picture')?.querySelector('source');
    if(source && el.currentSrc.includes('/studio/covers/')){source.remove();return}
    source?.remove();
    delete el.dataset.cover;
    el.src='/LibriVox/public_html/studio/book.svg';
  }
}
bind(document,'error',e=>fallback(e.target),true);
document.querySelectorAll('img[data-cover]').forEach(el=>{if(el.complete&&!el.naturalWidth)fallback(el)});
const compact=matchMedia('(max-width:650px)');
function sizeSearch(){field.placeholder=compact.matches?'Search audiobooks…':'Search books, authors, narrators and more…'}
bind(compact,'change',sizeSearch);sizeSearch();
  const filter=document.querySelector('#filter');
  if(filter)filter.oninput=()=>{
    const term=filter.value.toLowerCase().trim();
    document.querySelectorAll('.row').forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(term));
    document.querySelector('#empty').hidden=!!document.querySelector('.row:not([hidden])');
  };
  bind(document,'click',e=>document.querySelectorAll('.files[open]').forEach(d=>{if(!d.contains(e.target))d.open=false}));
  bind(document,'keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.files').forEach(d=>d.open=false)});
// The preview stays inside its book's pointer and focus area, including the gap.
const previews=document.querySelectorAll('.peek');
function placePreview(panel){
 if(!panel.open)return;
 const card=panel.closest('article,.spot'), box=panel.querySelector('.bubble');
 const rect=card.getBoundingClientRect(), trigger=panel.querySelector('summary').getBoundingClientRect();
 const edge=12, gap=10, width=document.documentElement.clientWidth, height=innerHeight;
 const bottom=Math.min(height,document.querySelector('.hasDeck .deck:not([hidden])')?.getBoundingClientRect().top??height)-edge;
 const clamp=(x,min,max)=>Math.max(min,Math.min(x,max));
 box.style.width=Math.min(348,width-2*edge)+'px';
 const w=box.offsetWidth;
 const side=card.matches('.card') && (rect.right+gap+w<=width-edge || rect.left-gap-w>=edge);
 let x,y;
 if(side){
   const right=rect.right+gap+w<=width-edge;
   x=right?rect.right+gap:rect.left-gap-w;
   box.style.maxHeight=Math.max(90,Math.min(410,bottom-edge))+'px';
   y=clamp(rect.top,edge,bottom-box.offsetHeight);
   panel.dataset.side=right?'right':'left';
 }else{
   const above=trigger.top-edge-gap, below=bottom-trigger.bottom-gap;
   const up=above>=below;
   box.style.maxHeight=Math.max(90,Math.min(410,up?above:below))+'px';
   x=clamp(trigger.right-w,edge,width-w-edge);
   y=up?trigger.top-gap-box.offsetHeight:trigger.bottom+gap;
   panel.dataset.side=up?'above':'below';
 }
 box.style.left=Math.round(x-rect.left-card.clientLeft)+'px';
 box.style.top=Math.round(y-rect.top-card.clientTop)+'px';
}
for(const panel of previews){
 const card=panel.closest('article,.spot'),summary=panel.querySelector('summary');
 let enter,leave;
 const cancel=()=>{clearTimeout(enter);clearTimeout(leave)};
 const hide=()=>{cancel();panel.open=false};
 const show=()=>{cancel();panel.open=true;placePreview(panel)};
 signal.addEventListener('abort',cancel);
 summary.addEventListener('click',cancel);
 card.addEventListener('pointerenter',e=>{
   cancel();
   if(e.pointerType==='mouse'&&!panel.open)enter=setTimeout(show,450);
 });
 card.addEventListener('pointerleave',()=>{
   cancel();
   if(!panel.contains(document.activeElement))leave=setTimeout(hide,220);
 });
 card.addEventListener('focusin',e=>{
   cancel();
   if(e.target.matches('a[href^="?book="]:focus-visible'))show();
 });
 card.addEventListener('focusout',e=>{if(!card.contains(e.relatedTarget)&&!card.matches(':hover'))hide()});
 panel.addEventListener('toggle',()=>{
   if(!panel.open)return;
   for(const other of document.querySelectorAll('.peek[open]'))if(other!==panel)other.open=false;
   panel.querySelector('.bubble').scrollTop=0;
   placePreview(panel);
 });
 bind(document,'keydown',e=>{
   if(e.key!=='Escape')return;
   if(panel.querySelector('.bubble').contains(document.activeElement))summary.focus();
   hide();
 });
}
bind(document,'click',e=>{for(const panel of document.querySelectorAll('.peek[open]'))if(!panel.contains(e.target))panel.open=false});
function repositionPreviews(){document.querySelectorAll('.peek[open]').forEach(placePreview)}
bind(window,'resize',repositionPreviews);
bind(window,'scroll',repositionPreviews,{passive:true});

const expandGenres=document.querySelector('#expandGenres');
if(expandGenres){
 const sections=[...document.querySelectorAll('.genres details')];
 const expanded=()=>sections.every(section=>section.open);
 const label=()=>expandGenres.textContent=expanded()?'Collapse all':'Expand all';
 expandGenres.hidden=!sections.length;
 expandGenres.onclick=()=>{
   const open=!expanded();
   for(const section of sections)section.open=open;
   label();
 };
 for(const section of sections)section.addEventListener('toggle',label);
 label();
}
const appMenu=document.querySelector('.app-menu');
if(appMenu){
 bind(document,'click',event=>{if(!appMenu.contains(event.target))appMenu.open=false});
 bind(document,'keydown',event=>{if(event.key==='Escape'&&appMenu.open){appMenu.open=false;appMenu.querySelector('summary').focus()}});
}

// Keep both cards in place and show open subgenres directly below their row.
const genreGrid=document.querySelector('.g-grid');
if(genreGrid){
 const cards=Array.from(genreGrid.children);
 const narrow=matchMedia('(max-width:760px)');
 const panels=[];
 for(const [index,card] of cards.entries()){
   if(card.tagName!=='DETAILS')continue;
   const panel=document.createElement('section');
   panel.className='g-panel';
   panel.id='subgenres-'+index;
   const title=card.querySelector('.g-title').textContent;
   const label=document.createElement('h3');
   label.textContent=title;
   panel.append(label);
   panel.setAttribute('aria-label',title+' subgenres');
   card.querySelector('summary').setAttribute('aria-controls',panel.id);
   const items=document.createElement('div');
   items.className='g-items';
   items.append(...Array.from(card.children).slice(1));
   panel.append(items);
   const sync=()=>{panel.hidden=!card.open};
   sync();
   card.addEventListener('toggle',sync);
   panels.push({index,panel});
 }
 function arrange(){
   for(const {index,panel} of [...panels].reverse()){
     const end=narrow.matches?index:Math.min(index+(index%2===0?1:0),cards.length-1);
     cards[end].after(panel);
   }
 }
 arrange();
 bind(narrow,'change',arrange);
}


};
