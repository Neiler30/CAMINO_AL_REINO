const PREFIX = 'camino-reino-pwa-';
const SHELL = PREFIX + 'v109';
const ASSETS = SHELL + '-assets';
const OFFLINE = new URL('offline.html', self.registration.scope).href;
const CORE = [OFFLINE, './imgs/app-192.png', './imgs/mobile/icons/home-logo-v1.webp'];
const MAX_ASSETS = 180;

self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const cache = await caches.open(SHELL);
    await cache.addAll(CORE.map(url => new Request(url, { cache: 'reload' })));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const names = await caches.keys();
    await Promise.all(names.filter(key => key.startsWith(PREFIX) && key !== SHELL && key !== ASSETS)
      .map(key => caches.delete(key)));
    await self.clients.claim();
  })());
});

// Cache only public game resources. Keep private pages, game state and media streams online.
async function remember(request, response) {
  if (response.status !== 200 || response.redirected ||
      /private|no-store/i.test(response.headers.get('Cache-Control') || '') ||
      /text\/html/i.test(response.headers.get('Content-Type') || '')) return;
  const cache = await caches.open(ASSETS);
  await cache.put(request, response);
  const keys = await cache.keys();
  if (keys.length > MAX_ASSETS) {
    await Promise.all(keys.slice(0, keys.length - MAX_ASSETS).map(key => cache.delete(key)));
  }
}

self.addEventListener('fetch', event => {
  const { request } = event;
  if (request.method !== 'GET' || !request.url.startsWith(self.registration.scope) || request.headers.has('range')) return;
  if (request.mode === 'navigate') {
    // Some engines send Sec-Fetch-Dest: empty when the worker relays a navigation.
    // This hint only selects the shell. The normal PHP controller still authorizes the page.
    const headers = new Headers(request.headers);
    headers.set('X-Camino-Dest', request.destination);
    event.respondWith(fetch(request, {headers}).catch(() => caches.match(OFFLINE, { cacheName: SHELL })));
    return;
  }
  const path = request.url.slice(self.registration.scope.length).split('?')[0];
  if (!/^(imgs|css|js|fonts)\/.+\.(avif|css|gif|ico|jpe?g|js|otf|png|svg|ttf|webp|woff2?)$/i.test(path)) return;

  const cached = caches.match(request, { cacheName: SHELL }).then(hit =>
    hit || caches.match(request, { cacheName: ASSETS })).catch(() => null);
  // Prefer cached illustrations, but always check for fresh code and styles.
  const network = fetch(request);
  event.waitUntil(network.then(response => remember(request, response.clone())).catch(() => {}));
  const fallback = () => new Response('', { status: 504, statusText: 'Offline' });
  event.respondWith(/\.(js|css)$/i.test(path)
    ? network.catch(async () => (await cached) || fallback())
    : cached.then(hit => hit || network.catch(fallback)));
});

const pulseEndpoint = new URL('api/pulse', self.registration.scope);
async function pulseReceipt(op, ticket, action="") {
  const response = await fetch(pulseEndpoint, {
    method: 'POST', credentials: 'same-origin', cache: 'no-store',
    headers: {'Content-Type':'application/json'}, body: JSON.stringify({op,ticket,action})
  });
  if (!response.ok) return null;
  return response.json();
}
self.addEventListener('push', event => {
  let ticket;
  try { ticket = event.data.json().data.pulse; } catch { return; }
  if (!/^[a-f0-9]{64}$/.test(ticket)) return;
  event.waitUntil((async () => {
    const notice = await pulseReceipt('receive',ticket);
    if (!notice) return;
    const linked = notice.tag === 'linked';
    const base={
      body:notice.message, tag:notice.tag, data:{pulse:true,linked,ticket},
      icon:new URL(notice.icon || 'imgs/app-192.png', self.registration.scope).href,
      lang:'es', renotify:false
    };
    const rich={...base},support=self.Notification?.prototype||{};
    if(notice.badge && 'badge' in support)rich.badge=new URL(notice.badge,self.registration.scope).href;
    let media=notice.image?'unsupported':'text';
    if(notice.image && 'image' in support){
      media='url';
      rich.image=new URL(notice.image,self.registration.scope).href;
      if(notice.illustration?.startsWith('data:image/webp;base64,')&&notice.illustration.length<140000){
        try{
          const blob=await (await fetch(notice.illustration)).blob();
          const bitmap=await createImageBitmap(blob);
          bitmap.close();
          rich.image=notice.illustration;
          media='inline';
        }catch{} // Keep the public URL if this browser cannot decode in a worker.
      }
    }
    if(notice.vibrate && 'vibrate' in support)rich.vibrate=[90,60,100];
    if(notice.actions?.length && 'actions' in support)rich.actions=notice.actions.slice(0,self.Notification.maxActions??2);
    try{await self.registration.showNotification(notice.title,rich)}
    catch{media='fallback';await self.registration.showNotification(notice.title,base)}
    if (linked) {
      for (const client of await clients.matchAll({type:'window',includeUncontrolled:true})) {
        if (client.url.startsWith(self.registration.scope)) client.postMessage({type:'pulse-linked'});
      }
    } else await pulseReceipt('displayed',ticket,media);
  })());
});
self.addEventListener('notificationclick', event => {
  const data=event.notification.data;
  if (!data?.pulse) return;
  event.notification.close();
  event.waitUntil((async () => {
    const receipt=data.linked ? {destination:'ajustes'} : await pulseReceipt('opened',data.ticket,event.action||'body').catch(()=>null);
    const target=new URL(receipt?.destination || 'inicio', self.registration.scope);
    if (!target.href.startsWith(self.registration.scope)) return;
    const windows=await clients.matchAll({type:'window',includeUncontrolled:true});
    const open=windows.find(c=>c.frameType==='top-level' && c.url.startsWith(self.registration.scope)
      && /^(inicio|camino|premios|ranking|perfil|clanes|eventos|ajustes|comunidad)([?#]|$)/.test(c.url.slice(self.registration.scope.length)));
    // Never navigate a live game or an admin tab away from its work.
    if(open){
      try{
        if(open.url===target.href){await open.focus();return}
        const page=await open.navigate(target.href);
        if(page){await page.focus();return}
      }catch{}
    }
    await clients.openWindow(target.href);
  })());
});
