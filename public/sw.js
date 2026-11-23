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

const VERSION = 'v7';
const SHELL = `bloodlink-shell-${VERSION}`;
const BUILD = `bloodlink-build-${VERSION}`;
const STATIC = `bloodlink-static-${VERSION}`;
const KEEP = [SHELL, BUILD, STATIC];

const OFFLINE_URL = '/offline';
// /my-check-in and the QR library are kept so a member's saved check-in QR opens with no connection.
// The page itself holds no personal data (the code is read from the phone's own storage).
const CHECKIN_URL = '/my-check-in';
const PRECACHE = [
    OFFLINE_URL, CHECKIN_URL, '/vendor/qrcode-generator-1.4.4/qrcode.min.js',
    '/favicon.svg', '/icons/icon-192.png', '/apple-touch-icon.png',
];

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

    // Pages: always from the network; the offline page when the network fails, when the server
    // answers with "gateway down" (the proxy or tunnel is up but BloodLink is not), or when it does
    // not answer within PAGE_TIMEOUT_MS. The offline page tells these apart for the person.
    if (request.mode === 'navigate') {
        event.respondWith(pageOrOffline(request, url));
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

// 502/503/504: a proxy, tunnel or maintenance mode answered for a server that is not there. 52x: the
// same from Cloudflare. A 500 is the app's own error page and is shown as it is.
const SERVER_DOWN = [502, 503, 504, 520, 521, 522, 523, 524, 525, 526, 530];
const PAGE_TIMEOUT_MS = 15000;

// The offline page is saved with data-reason="unknown". The worker knows what it saw, so it writes that
// into the copy it hands over, and the page words itself to match:
//   server  a proxy or tunnel answered for a server that is down: the phone IS online, BloodLink is not
//   slow    nothing came back within PAGE_TIMEOUT_MS
//   failed  the request itself failed (no signal, or the server refused the connection: the browser
//           cannot tell these apart, so the page does not claim to know)
async function offlinePage(url, reason) {
    // The check-in page is its own fallback: it works from what the phone saved.
    if (url && url.pathname === CHECKIN_URL) return caches.match(CHECKIN_URL, { cacheName: SHELL });

    const saved = await caches.match(OFFLINE_URL, { cacheName: SHELL });
    if (!saved) return saved;
    try {
        const html = (await saved.text()).replace('data-reason="unknown"', `data-reason="${reason}"`);
        const headers = new Headers(saved.headers);
        // The body was decoded and changed length, so the saved length and encoding no longer apply.
        headers.delete('content-length');
        headers.delete('content-encoding');
        return new Response(html, { status: saved.status, statusText: saved.statusText, headers });
    } catch (e) {
        return saved;
    }
}

// The timer only stops waiting; the request itself is left alone (re-making a navigation request
// with an abort signal would change how redirects, such as the sign-in one, are handled).
async function pageOrOffline(request, url) {
    let timer;
    const giveUp = new Promise((resolve) => { timer = setTimeout(() => resolve(null), PAGE_TIMEOUT_MS); });
    try {
        const response = await Promise.race([fetch(request), giveUp]);
        if (response === null) return await offlinePage(url, 'slow');
        if (SERVER_DOWN.includes(response.status)) return await offlinePage(url, 'server');
        return response;
    } catch (e) {
        return await offlinePage(url, 'failed');
    } finally {
        clearTimeout(timer);
    }
}

function isPublicStatic(path) {
    return path === '/favicon.svg'
        || path === '/apple-touch-icon.png'
        || path.startsWith('/icons/')
        || path.startsWith('/imgs/')
        || path.startsWith('/css/');
}

async function cacheFirst(request, cacheName) {
    // Any cache: the QR library is saved ahead of time with the shell, not in the build cache.
    const cached = await caches.match(request);
    if (cached) return cached;

    const cache = await caches.open(cacheName);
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
