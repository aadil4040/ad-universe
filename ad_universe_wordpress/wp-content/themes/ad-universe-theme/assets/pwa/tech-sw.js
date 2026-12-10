/* AD Field Technician PWA Service Worker (Static Shell Cache Only — Never caches authenticated API/HTML responses) */
const AD_TECH_CACHE = 'ad-field-tech-pwa-v1';

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(AD_TECH_CACHE).then((cache) => {
      const assets = (self.AD_PWA_PRECACHE || []).filter(Boolean);
      return assets.length ? cache.addAll(assets).catch(() => {}) : Promise.resolve();
    })
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((k) => k.startsWith('ad-field-tech-pwa-') && k !== AD_TECH_CACHE)
          .map((k) => caches.delete(k))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.includes('admin-ajax.php') || url.pathname.includes('wp-admin')) return;
  const isStaticAsset = /\.(css|js|png|jpg|jpeg|webp|svg|woff2?)$/i.test(url.pathname);
  if (!isStaticAsset) return;

  event.respondWith(
    fetch(req)
      .then((res) => {
        if (res && res.status === 200) {
          const clone = res.clone();
          caches.open(AD_TECH_CACHE).then((c) => c.put(req, clone)).catch(() => {});
        }
        return res;
      })
      .catch(() => caches.match(req))
  );
});
