const CACHE_NAME = 'vita-static-v1';

const STATIC_PATH_PREFIXES = ['/build/', '/icons/'];
const STATIC_EXTENSIONS = /\.(?:css|js|mjs|woff2?|ttf|otf|eot|png|jpg|jpeg|webp|svg|ico)$/i;

self.addEventListener('install', (event) => {
  event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  // Skip non-GET requests
  if (request.method !== 'GET') {
    return;
  }

  let url;
  try {
    url = new URL(request.url);
  } catch {
    return;
  }

  // Skip external origins
  if (url.origin !== self.location.origin) {
    return;
  }

  // Skip API, checkout, and logout endpoints
  if (
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/plans/checkout') ||
    url.pathname === '/logout'
  ) {
    return;
  }

  // Network-First for HTML navigation requests so auth session & dashboard stay fresh
  const isNavigation =
    request.mode === 'navigate' ||
    (request.headers.get('accept') || '').includes('text/html');

  if (isNavigation) {
    event.respondWith(
      fetch(request).catch(() => caches.match(request))
    );
    return;
  }

  // Cache-First for local static assets (/build/*, /icons/*, local CSS/JS/fonts/images)
  const isStaticAsset =
    STATIC_PATH_PREFIXES.some((prefix) => url.pathname.startsWith(prefix)) ||
    STATIC_EXTENSIONS.test(url.pathname);

  if (isStaticAsset) {
    event.respondWith(
      caches.open(CACHE_NAME).then((cache) =>
        cache.match(request).then((cached) => {
          if (cached) {
            return cached;
          }
          return fetch(request).then((response) => {
            if (response && response.ok && response.type === 'basic') {
              cache.put(request, response.clone());
            }
            return response;
          });
        })
      )
    );
  }
});
