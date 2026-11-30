const CACHE_NAME = 'simaleo-pwa-v1';
const OFFLINE_URL = '/offline.html';

const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/favicon.ico',
    '/manifest.json',
    '/logo%20aplikasi/MALEO_LOGO_CLEAN.png',
    '/logo%20aplikasi/SIDEBAR_LOGO_CROPPED.png',
    '/icons/icon-72x72.png',
    '/icons/icon-96x96.png',
    '/icons/icon-128x128.png',
    '/icons/icon-144x144.png',
    '/icons/icon-152x152.png',
    '/icons/icon-180x180.png',
    '/icons/icon-192x192.png',
    '/icons/icon-384x384.png',
    '/icons/icon-512x512.png',
    '/icons/icon-maskable-192x192.png',
    '/icons/icon-maskable-512x512.png',
    '/icons/apple-touch-icon.png'
];

// Install Event: Pre-cache core assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS);
        }).then(() => {
            return self.skipWaiting();
        })
    );
});

// Activate Event: Clean up old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((name) => {
                    if (name !== CACHE_NAME) {
                        return caches.delete(name);
                    }
                })
            );
        }).then(() => {
            return self.clients.claim();
        })
    );
});

// Fetch Event
self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Hanya tangani GET requests
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Jangan cache request ke browser-sync / vite dev server / hot reload
    if (url.pathname.includes('/@vite/') || url.pathname.includes('/@fs/') || url.port === '5173') {
        return;
    }

    // Bypass Service Worker untuk URL download berkas / PDF / export / cetak
    if (
        url.pathname.includes('/export') || 
        url.pathname.includes('/bast-pdf') || 
        url.pathname.includes('/print') ||
        url.pathname.endsWith('.pdf') ||
        url.pathname.endsWith('.xlsx')
    ) {
        return;
    }

    // 1. Navigation requests (Halaman Web / Inertia) -> Network First dengan Fallback Offline
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    return networkResponse;
                })
                .catch(async () => {
                    const cache = await caches.open(CACHE_NAME);
                    const offlinePage = await cache.match(OFFLINE_URL);
                    return offlinePage || new Response('Offline', { status: 503, statusText: 'Service Unavailable' });
                })
        );
        return;
    }

    // 2. Static Assets (Icons, Images, Fonts, Build JS/CSS) -> Stale-While-Revalidate
    const isStaticAsset = (
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname.startsWith('/logo%20aplikasi/') ||
        url.pathname.endsWith('.png') ||
        url.pathname.endsWith('.jpg') ||
        url.pathname.endsWith('.jpeg') ||
        url.pathname.endsWith('.svg') ||
        url.pathname.endsWith('.webp') ||
        url.pathname.endsWith('.woff2') ||
        url.pathname.endsWith('.woff') ||
        url.pathname.endsWith('.ttf') ||
        url.hostname === 'fonts.googleapis.com' ||
        url.hostname === 'fonts.gstatic.com'
    );

    if (isStaticAsset) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) => {
                return cache.match(request).then((cachedResponse) => {
                    const fetchPromise = fetch(request).then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200) {
                            cache.put(request, networkResponse.clone());
                        }
                        return networkResponse;
                    }).catch(() => {
                        // Jika offline dan tidak ada di cache
                        return cachedResponse;
                    });

                    return cachedResponse || fetchPromise;
                });
            })
        );
        return;
    }

    // Default: fetch from network
    event.respondWith(
        fetch(request).catch(() => {
            return caches.match(request);
        })
    );
});
