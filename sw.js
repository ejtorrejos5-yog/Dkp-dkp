const CACHE_NAME = 'dkp-loader-v1';
const LOADER_URL = './offline-loader.html';
const PRECACHE_ASSETS = [
  LOADER_URL,
  './assets/logo.jpg',
  './assets/icon-192.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_ASSETS))
      .catch(() => {})
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((k) => k.startsWith('dkp-loader-') && k !== CACHE_NAME)
          .map((k) => caches.delete(k))
      ))
      .then(() => self.clients.claim())
  );
});

function isRenderWakingHtml(text) {
  if (!text) return false;
  const lower = text.toLowerCase();
  return (
    lower.includes('render') &&
    (lower.includes('spinning up') ||
      lower.includes('waking up') ||
      lower.includes('service is waking') ||
      lower.includes('please wait while we'))
  );
}

let readyUntil = 0;

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'DKP_READY') {
    readyUntil = Date.now() + 20000;
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  let url;
  try {
    url = new URL(req.url);
  } catch (_) {
    return;
  }

  // Only handle same-origin requests
  if (url.origin !== self.location.origin) return;

  // Serve cached loader assets cleanly even while server wakes up
  if (url.pathname.endsWith('/assets/logo.jpg') || url.pathname.endsWith('/assets/icon-192.png')) {
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req))
    );
    return;
  }

  // Never intercept API calls, health checks, or file downloads
  if (
    url.pathname.includes('/api/') ||
    url.pathname.endsWith('/health.php') ||
    url.pathname.endsWith('/download.php') ||
    url.pathname.endsWith('/download-desktop.php')
  ) {
    return;
  }

  // Intercept page navigations: if Render is sleeping/slow (>4.5s) or returns 502/503/504,
  // show our branded DKP wake-up loader instead of Render's default waking screen.
  if (req.mode === 'navigate') {
    event.respondWith((async () => {
      const controller = new AbortController();
      const timeoutMs = Date.now() < readyUntil ? 15000 : 4500;
      const timer = setTimeout(() => controller.abort(), timeoutMs);

      try {
        const res = await fetch(req, { signal: controller.signal });
        clearTimeout(timer);

        if (res.status === 502 || res.status === 503 || res.status === 504) {
          const cached = await caches.match(LOADER_URL);
          return cached || res;
        }

        const ct = (res.headers.get('content-type') || '').toLowerCase();
        const cl = parseInt(res.headers.get('content-length') || '0', 10);
        if (ct.includes('text/html') && (cl === 0 || cl < 25000)) {
          const copy = res.clone();
          const html = await copy.text();
          if (html.length < 25000 && isRenderWakingHtml(html)) {
            const cached = await caches.match(LOADER_URL);
            return cached || res;
          }
        }

        return res;
      } catch (_) {
        clearTimeout(timer);
        const cached = await caches.match(LOADER_URL);
        if (cached) return cached;
        return new Response('Loading Dinking Problems… Please refresh.', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=utf-8' }
        });
      }
    })());
  }
});
