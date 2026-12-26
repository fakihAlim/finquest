const CACHE_NAME = 'finquest-static-v3';
const BASE_PATH = new URL(self.registration.scope).pathname.replace(/\/$/, '');
const OFFLINE_URL = `${BASE_PATH}/offline.html`;

const STATIC_ASSETS = [
    OFFLINE_URL,
    `${BASE_PATH}/manifest.webmanifest`,
    `${BASE_PATH}/icons/icon-192.png`,
    `${BASE_PATH}/icons/icon-512.png`,
    `${BASE_PATH}/icons/apple-touch-icon.png`,
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Hanya tangani GET origin yang sama; jangan pernah cache mutasi atau data Inertia/keuangan.
    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.headers.get('X-Inertia') === 'true') {
        return;
    }

    const isStaticAsset =
        url.pathname.startsWith(`${BASE_PATH}/build/`) ||
        url.pathname.startsWith(`${BASE_PATH}/images/`) ||
        url.pathname.startsWith(`${BASE_PATH}/icons/`) ||
        url.pathname === `${BASE_PATH}/manifest.webmanifest` ||
        url.pathname === OFFLINE_URL;

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((response) => {
                    if (response && response.status === 200 && response.type === 'basic') {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                });
            }),
        );
        return;
    }

    // Navigasi HTML: selalu network-first, hanya fallback ke halaman offline saat benar-benar terputus.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
    }
});
