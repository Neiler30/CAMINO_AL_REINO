const PREFIX = 'camino-reino-pwa-';
const SHELL = PREFIX + 'v103';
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
