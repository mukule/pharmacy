/* Hesabu Pharmacy service worker
 *
 * - Static assets (/assets/*, CDN css/js/fonts): cache-first, versioned cache.
 * - POST/PUT/DELETE and /api/*: network only (never cached, never queued yet).
 * - Page navigations: network only, falling back to the pre-cached /offline page.
 *   Authenticated HTML is NEVER written to the cache (shared counter phones).
 *
 * Bump VERSION when cached assets change.
 */
const VERSION = 'hesabu-v6';
const STATIC_CACHE = VERSION + '-static';
const OFFLINE_URL = '/offline';

const PRECACHE = [
    OFFLINE_URL,
    '/assets/css/app.css',
    '/assets/js/app.js',
    '/assets/js/native.js',
    '/assets/icons/myhesabu-icon-192.png',
    '/assets/icons/myhesabu-icon-512.png',
    '/assets/icons/myhesabu-maskable-512.png',
];

const CDN_HOSTS = ['cdn.jsdelivr.net'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => Promise.all(PRECACHE.map((url) =>
                cache.add(new Request(url, { cache: 'reload' })).catch(() => null))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    if (url.origin === self.location.origin) {
        return url.pathname.startsWith('/assets/');
    }
    return CDN_HOSTS.includes(url.hostname) && /\.(css|js|woff2?|ttf|map)$/.test(url.pathname);
}

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) return cached;
    const response = await fetch(request);
    if (response && (response.ok || response.type === 'opaque')) {
        const cache = await caches.open(STATIC_CACHE);
        cache.put(request, response.clone());
    }
    return response;
}

async function navigationWithOfflineFallback(request) {
    try {
        return await fetch(request);
    } catch (e) {
        const offline = await caches.match(OFFLINE_URL);
        return offline || new Response('You are offline.', { status: 503, headers: { 'Content-Type': 'text/plain' } });
    }
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Writes and API calls go straight to the network.
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin === self.location.origin && url.pathname.startsWith('/api/')) return;

    if (request.mode === 'navigate') {
        event.respondWith(navigationWithOfflineFallback(request));
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(cacheFirst(request));
    }
    // Everything else (JSON from /pos/search, exports, receipts): default network behaviour.
});
