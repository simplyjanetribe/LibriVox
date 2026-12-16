'use strict';
// Only static LibriVox interface files belong in this cache.
const prefix='bws-librivox-ui-';
const cacheName=prefix+'639e02ce15dccc';
const root=new URL(self.registration.scope);
const assets=['shelf.html','manifest.webmanifest','app-icons/public-domain-license.gif','app-icons/icon-192.png','app-icons/icon-512.png',
  'public_html/studio/player.js','public_html/studio/navigation.js','public_html/studio/theme.js','public_html/studio/library.css','public_html/studio/library.js','public_html/studio/app.js',
  'public_html/studio/logo.svg','public_html/studio/book.svg','public_html/studio/london.svg',
  ...[56,133,200,253,271,314,332,449].map(id=>'public_html/studio/'+id+'.svg')
].map(p=>new URL(p,root).href);
self.addEventListener('install',e=>e.waitUntil((async()=>{
 const cache=await caches.open(cacheName);
 await Promise.all(assets.map(async url=>{
   const response=await fetch(url,{cache:'reload',credentials:'omit',redirect:'error'});
   if(!response.ok||(!url.endsWith('shelf.html')&&response.headers.get('Content-Type')?.includes('text/html')))throw Error('Missing app file');
   await cache.put(url,response);
 }));
})()));
self.addEventListener('message',e=>{if(e.data==='activate')e.waitUntil(self.skipWaiting())});
self.addEventListener('activate',e=>e.waitUntil((async()=>{
 for(const name of await caches.keys())if(name.startsWith(prefix)&&name!==cacheName)await caches.delete(name);
 await self.clients.claim();
})()));
self.addEventListener('fetch',e=>{
 const req=e.request,url=new URL(req.url);
 if(req.method!=='GET'||url.origin!==root.origin||!url.pathname.startsWith(root.pathname))return;
 const canonical=url.origin+url.pathname;
 if(url.pathname.endsWith('.js')||url.pathname.endsWith('.css')){
   const version=url.searchParams.get('v');
   if(version && version!=='20' && !(url.pathname.endsWith('/theme.js')&&version==='2'))return;
 }
 if(req.mode==='navigate'||(url.pathname===root.pathname+'shelf.html'&&req.headers.get('X-LV-View'))){
   if(![root.pathname,root.pathname+'index.php',root.pathname+'shelf.html'].includes(url.pathname))return;
   const shelf=async()=> (await caches.open(cacheName)).match(assets[0]);
   e.respondWith(url.pathname===root.pathname+'shelf.html'||!self.navigator.onLine?shelf():fetch(req).catch(shelf));
 }else if(assets.includes(canonical)){
   e.respondWith((async()=> (await (await caches.open(cacheName)).match(canonical)) || fetch(req))());
 }
});

