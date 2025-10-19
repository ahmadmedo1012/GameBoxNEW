// Service Worker for GameBox
const CACHE_NAME = 'gamebox-v1';
const urlsToCache = [
    '/',
    '/catalog.php',
    '/assets/css/core.min.css',
    '/assets/js/core.min.js',
    '/favicon.ico'
];

self.addEventListener('install', function(event) {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(function(cache) {
                return cache.addAll(urlsToCache);
            })
    );
});

self.addEventListener('fetch', function(event) {
    event.respondWith(
        caches.match(event.request)
            .then(function(response) {
                if (response) {
                    return response;
                }
                return fetch(event.request);
            }
        )
    );
});
