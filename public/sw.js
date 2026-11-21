/*
 * BloodLink service worker (PWA plan, phase 2).
 *
 * Pages are NEVER cached: they hold personal data and live stock and request numbers, and a stale or
 * someone else's page on a shared phone is worse than none. When a page cannot load, the precached
 * /offline page is shown instead. Only public files are kept: the Vite build (hashed names, never
 * change), the self-hosted libraries in /vendor, icons, landing images and the public stylesheets. Everything else (POST, /avatars,
 * documents, CSV exports, other sites) is left to the browser untouched.
 *
 * Changing what is cached: bump VERSION; old caches are deleted on activate.
 *
 * Kill switch: if a release of this file ever misbehaves, replace it with
 *   self.addEventListener('install', () => self.skipWaiting());
 *   self.addEventListener('activate', (e) => e.waitUntil(
 *     caches.keys().then((k) => Promise.all(k.map((n) => caches.delete(n))))
 *       .then(() => self.registration.unregister())));
 * and deploy; every browser drops the worker on its next visit.
 */

const VERSION = 'v3';
const SHELL = `bloodlink-shell-${VERSION}`;
const BUILD = `bloodlink-build-${VERSION}`;
const STATIC = `bloodlink-static-${VERSION}`;
const KEEP = [SHELL, BUILD, STATIC];

const OFFLINE_URL = '/offline';
const PRECACHE = [OFFLINE_URL, '/favicon.svg', '/icons/icon-192.png', '/apple-touch-icon.png'];

// How many files each runtime cache may hold before the oldest are dropped.
const LIMITS = { [BUILD]: 120, [STATIC]: 60 };

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL)
            .then((cache) => cache.addAll(PRECACHE.map((url) => new Request(url, { cache: 'reload' }))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((names) => Promise.all(names.filter((n) => n.startsWith('bloodlink-') && !KEEP.includes(n)).map((n) => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Pages: always from the network; the offline page only when the network fails.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL, { cacheName: SHELL }))
        );
        return;
    }

    // Vite output (content-hashed names) and public/vendor (folders named by library version):
    // a cached copy is always the right one.
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/vendor/')) {
        event.respondWith(cacheFirst(request, BUILD));
        return;
    }

    // Public, unhashed files: answer from the cache at once, refresh it in the background.
    if (isPublicStatic(url.pathname)) {
        event.respondWith(staleWhileRevalidate(request, STATIC, event));
    }
    // Anything else goes to the network as if there were no service worker.
});

function isPublicStatic(path) {
    return path === '/favicon.svg'
        || path === '/apple-touch-icon.png'
        || path.startsWith('/icons/')
        || path.startsWith('/imgs/')
        || path.startsWith('/css/');
}

async function cacheFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);
    if (cached) return cached;

    const response = await fetch(request);
    if (response.ok && response.type === 'basic') {
        await cache.put(request, response.clone());
        trim(cacheName);
    }
    return response;
}

async function staleWhileRevalidate(request, cacheName, event) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);

    const refresh = fetch(request).then(async (response) => {
        if (response.ok && response.type === 'basic') {
            await cache.put(request, response.clone());
            trim(cacheName);
        }
        return response;
    });

    if (cached) {
        event.waitUntil(refresh.catch(() => {}));
        return cached;
    }
    return refresh;
}

async function trim(cacheName) {
    const limit = LIMITS[cacheName];
    if (!limit) return;
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    // Cache keys come back in insertion order: drop the oldest first.
    for (const key of keys.slice(0, Math.max(0, keys.length - limit))) {
        await cache.delete(key);
    }
}
