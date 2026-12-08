const CACHE='mandarijn-kostverlorenvaart-23b77af069b9';
const ASSETS=['./meting.js','./','./index.html','./manifest.webmanifest','./informatie/','./informatie/hsk-woorden.json','./assets/apple-touch-icon.png','./assets/favicon-32.png','./assets/icon-192.png','./assets/icon-512.png'];
self.addEventListener('install',event=>{event.waitUntil(caches.open(CACHE).then(cache=>cache.addAll(ASSETS)).then(()=>self.skipWaiting()));});
self.addEventListener('activate',event=>{event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('mandarijn-kostverlorenvaart-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim()));});
self.addEventListener('fetch',event=>{if(event.request.method!=='GET')return;const url=new URL(event.request.url);if(url.origin!==self.location.origin||url.pathname.endsWith('.php'))return;
if(event.request.mode==='navigate'){event.respondWith(fetch(event.request).then(response=>{if(response.ok){const copy=response.clone();event.waitUntil(caches.open(CACHE).then(c=>c.put(event.request,copy)));}return response;}).catch(()=>caches.match(event.request).then(r=>r||caches.match(new URL('index.html',self.registration.scope).href))));}
else{event.respondWith(caches.match(event.request).then(cached=>cached||fetch(event.request)));}});
