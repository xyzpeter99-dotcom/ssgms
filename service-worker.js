const CACHE_NAME = 'ssgms-v1.0';
const urlsToCache = [
  '/nalikule-ssgms/',
  '/nalikule-ssgms/index.html',
  '/nalikule-ssgms/dashboard.html',
  '/nalikule-ssgms/assets/css/style.css',
  '/nalikule-ssgms/assets/css/app.css',
  '/nalikule-ssgms/assets/js/auth.js'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(urlsToCache))
  );
});

self.addEventListener('fetch', event => {
  event.respondWith(
    caches.match(event.request).then(response => response || fetch(event.request))
  );
});
