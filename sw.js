const CACHE_NAME = 'powerwatch-static-v1';
const STATIC_ASSETS = [
    './assets/css/style.css',
    './assets/js/app.js',
    './assets/img/icon.svg'
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.addAll(STATIC_ASSETS);
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) { return k !== CACHE_NAME; })
                    .map(function (k) { return caches.delete(k); })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', function (event) {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    const isStaticAsset =
        url.origin === self.location.origin &&
        (url.pathname.endsWith('/assets/css/style.css') ||
         url.pathname.endsWith('/assets/js/app.js') ||
         url.pathname.endsWith('/assets/img/icon.svg'));

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        fetch(req).then(function (res) {
            const ct = (res.headers && res.headers.get('content-type')) || '';
            if (res && res.ok && res.type === 'basic' && ct.indexOf('text/html') === -1) {
                const copy = res.clone();
                caches.open(CACHE_NAME).then(function (cache) {
                    cache.put(req, copy);
                });
            }
            return res;
        }).catch(function () {
            return caches.match(req);
        })
    );
});
