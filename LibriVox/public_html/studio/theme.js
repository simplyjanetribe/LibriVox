'use strict';
(()=>{
 const key='lv-color-mode', system=matchMedia('(prefers-color-scheme: dark)');
 const saved=()=>{try{return localStorage.getItem(key)}catch{return null}};
 let preference=saved();
 function paint(){
   const night=preference==='night'||(preference!=='day'&&system.matches);
   document.documentElement.dataset.mode=night?'night':'day';
   document.querySelector('meta[name="theme-color"]').content=night?'#102025':'#153f46';
   const toggle=document.querySelector('#colorMode');
   if(!toggle)return;
   toggle.setAttribute('aria-label',toggle.title=night?'Switch to day mode':'Switch to night mode');
   toggle.querySelector('span').textContent=night?'Day':'Night';
   toggle.hidden=false;
 }
 paint();
 window.lvTheme=()=>{
   paint();
   document.querySelector('#colorMode').onclick=()=>{
     preference=document.documentElement.dataset.mode==='night'?'day':'night';
     try{localStorage.setItem(key,preference)}catch{}
     paint();
   };
 };
 system.addEventListener('change',paint);
 window.addEventListener('storage',e=>{if(e.key===key||e.key===null){preference=saved();paint()}});
 window.addEventListener('pageshow',e=>{if(e.persisted){preference=saved();paint()}});
})();
