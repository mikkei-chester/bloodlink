/*
 * BloodLink service worker (PWA plan, phase 2; saved pages added 2026-11-25).
 *
 * Pages always come from the network first. The one exception is a short list of a MEMBER'S OWN read-only
 * pages (isSavedPath: dashboard, drives, my requests, donation history, donor card): a good copy is kept in
 * the PAGES cache and shown, marked as a saved copy, only when the live page cannot load (no connection,
 * server down, or no answer in 15 s). Nothing else is kept: never organization or admin pages (live stock
 * and staff data), never writes, documents, exports or /avatars. Everything private stays on this device:
 *   - every signed-in page carries X-BloodLink-Account (a keyed hash of the account, SecurityHeaders); if
 *     it changes, or a page comes back with nobody signed in, every saved page is deleted;
 *   - signing out and "Remove saved pages" (Account Settings) delete them too (resources/js/app.js);
 *   - a copy older than SAVED_MAX_AGE_MS is never shown.
 * When nothing is saved for a page, the precached /offline page is shown instead. Besides pages, only
 * public files are kept: the Vite build (hashed names, never change), the self-hosted libraries in /vendor,
 * icons, landing images and the public stylesheets. Everything else (POST, /avatars, documents, CSV exports,
 * other sites) is left to the browser untouched.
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

const VERSION = 'v8';
const SHELL = `bloodlink-shell-${VERSION}`;
const BUILD = `bloodlink-build-${VERSION}`;
const STATIC = `bloodlink-static-${VERSION}`;
// Saved pages have their own version: bumping VERSION must not throw a member's saved pages away.
// (resources/js/app.js deletes every cache whose name starts with "bloodlink-pages".)
const PAGES = 'bloodlink-pages-p1';
const KEEP = [SHELL, BUILD, STATIC, PAGES];

const ACCOUNT_HEADER = 'x-bloodlink-account';
const SAVED_AT_HEADER = 'x-bl-saved-at';
const ACCOUNT_MARKER = '/__saved-pages-account'; // never fetched: a stored note of whose pages these are
const SAVED_MAX_AGE_MS = 7 * 24 * 60 * 60 * 1000;
const SAVED_LIMIT = 40;
// A member's own read-only pages. Not the organization or admin portals, not forms, not files.
function isSavedPath(path) {
    return /^\/(dashboard|drives|my-requests|donation-history)$/.test(path)
        || /^\/(drives|donors)\/\d+$/.test(path);
}

const OFFLINE_URL = '/offline';
// /my-check-in and the QR library are kept so a member's saved check-in QR opens with no connection.
// The page itself holds no personal data (the code is read from the phone's own storage).
const CHECKIN_URL = '/my-check-in';
const PRECACHE = [
    OFFLINE_URL, CHECKIN_URL, '/vendor/qrcode-generator-1.4.4/qrcode.min.js',
    '/favicon.svg', '/icons/icon-192.png', '/apple-touch-icon.png',
];

// How many files each runtime cache may hold before the oldest are dropped.
const LIMITS = { [BUILD]: 120, [STATIC]: 60, [PAGES]: SAVED_LIMIT };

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
        event.respondWith(pageOrOffline(request, url, event));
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
async function pageOrOffline(request, url, event) {
    let timer;
    const giveUp = new Promise((resolve) => { timer = setTimeout(() => resolve(null), PAGE_TIMEOUT_MS); });
    try {
        const response = await Promise.race([fetch(request), giveUp]);
        if (response === null) return await savedOrOffline(url, 'slow');
        if (SERVER_DOWN.includes(response.status)) return await savedOrOffline(url, 'server');
        keepPage(url, response, event);
        return response;
    } catch (e) {
        return await savedOrOffline(url, 'failed');
    } finally {
        clearTimeout(timer);
    }
}

// ---- Saved pages (a member's own read-only pages, see the header comment) ----

function savedKey(url) {
    return new Request(url.origin + url.pathname + url.search);
}

// Called with every page answer. Looks at what the server said and keeps, replaces or deletes saved pages.
function keepPage(url, response, event) {
    if (response.status !== 200) return;
    if (!(response.headers.get('content-type') || '').includes('text/html')) return;

    const account = response.headers.get(ACCOUNT_HEADER);
    if (!account) {
        // A page for nobody signed in (the sign-in page, the landing page after signing out): whoever the
        // saved pages belonged to is not signed in any more, so none of them stay on the device.
        event.waitUntil(forgetPages());
        return;
    }

    const copy = (!response.redirected && isSavedPath(url.pathname)) ? response.clone() : null;
    event.waitUntil((async () => {
        const cache = await caches.open(PAGES);
        const marker = await cache.match(ACCOUNT_MARKER);
        const savedFor = marker ? await marker.text() : null;
        if (savedFor !== account) {
            // Another person signed in on this device: the earlier person's pages go.
            for (const key of await cache.keys()) await cache.delete(key);
            await cache.put(ACCOUNT_MARKER, new Response(account));
        }
        if (!copy) return;

        const headers = new Headers(copy.headers);
        headers.set(SAVED_AT_HEADER, String(Date.now()));
        await cache.put(savedKey(url), new Response(await copy.blob(), { status: 200, statusText: copy.statusText, headers }));
        trim(PAGES);
    })().catch(() => {}));
}

async function forgetPages() {
    try {
        if (await caches.has(PAGES)) await caches.delete(PAGES);
    } catch (e) { /* nothing to forget */ }
}

// The saved copy of this page if there is a fresh one; otherwise the offline page.
async function savedOrOffline(url, reason) {
    const saved = await savedPage(url);
    return saved || offlinePage(url, reason);
}

// The copy is marked with when it was saved (data-saved-at on <html>): the page's own script
// (resources/js/app.js) shows the "Saved copy" bar and stops forms from being sent.
async function savedPage(url) {
    if (!isSavedPath(url.pathname)) return null;
    try {
        const hit = await caches.match(savedKey(url), { cacheName: PAGES, ignoreVary: true });
        if (!hit) return null;

        const savedAt = Number(hit.headers.get(SAVED_AT_HEADER));
        if (!savedAt || Date.now() - savedAt > SAVED_MAX_AGE_MS) return null;

        const html = (await hit.text()).replace(/<html\b/i, `<html data-saved-at="${savedAt}"`);
        const headers = new Headers(hit.headers);
        headers.delete('content-length');
        headers.delete('content-encoding');
        return new Response(html, { status: 200, statusText: 'OK', headers });
    } catch (e) {
        return null;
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
