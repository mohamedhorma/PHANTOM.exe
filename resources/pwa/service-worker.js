/*
 * Service worker of the engine. Served by App\Http\Controllers\PwaController,
 * which prepends VERSION, PRECACHE and OFFLINE_URL.
 *
 * What is cached, and how:
 * - Application shell (built JS/CSS, offline page, icons): precached at install,
 *   cache-first. A new build gives a new VERSION and a fresh shell cache.
 * - Pages already visited (HTML and Inertia data): network-first, kept as a
 *   best-effort copy (limited, may be evicted) for when the network is down.
 * - Content the user explicitly saved for offline (pages, articles, missions and
 *   their media): stored by the page in the "downloads-*" caches, served only
 *   when the network fails. Media are never cached unless saved this way.
 * - Fonts: stale-while-revalidate.
 *
 * Everything tied to the signed-in user is removed on logout or when another
 * user signs in on the same browser.
 */

/* global VERSION, PRECACHE, OFFLINE_URL */

const SHELL = `shell-${VERSION}`;
const PAGES_HTML = 'pages-html';
const PAGES_DATA = 'pages-data';
const DOWNLOADS_HTML = 'downloads-html'; // names shared with resources/js/lib/offline/downloads.ts
const DOWNLOADS_DATA = 'downloads-data';
const DOWNLOADS_MEDIA = 'downloads-media';
const RUNTIME = 'runtime';
const META = 'meta';
const USER_CACHES = [PAGES_HTML, PAGES_DATA, DOWNLOADS_HTML, DOWNLOADS_DATA, DOWNLOADS_MEDIA];
const PAGE_LIMIT = 60;

// Never stored: authentication screens, administration and the worker itself.
const NO_STORE = [/^\/(login|register|forgot-password|reset-password|verify-email|confirm-password|email|logout)\b/, /^\/admin\b/, /^\/sw\.js$/];

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            const cache = await caches.open(SHELL);
            // One by one: a single missing file must not prevent the install.
            await Promise.all(PRECACHE.map((url) => cache.add(new Request(url, { credentials: 'same-origin' })).catch(() => undefined)));
            await self.skipWaiting();
        })(),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const names = await caches.keys();
            await Promise.all(names.filter((name) => name.startsWith('shell-') && name !== SHELL).map((name) => caches.delete(name)));
            await self.clients.claim();
        })(),
    );
});

async function clearUserData() {
    await Promise.all(USER_CACHES.map((name) => caches.delete(name)));
}

self.addEventListener('message', (event) => {
    const data = event.data || {};

    if (data.type === 'user') {
        event.waitUntil(
            (async () => {
                const meta = await caches.open(META);
                const previous = await meta.match('/__engine_user');
                const previousId = previous ? await previous.text() : null;
                if (previousId !== null && previousId !== String(data.id)) {
                    await clearUserData();
                }
                await meta.put('/__engine_user', new Response(String(data.id)));
            })(),
        );
    }

    if (data.type === 'clear-user-data') {
        event.waitUntil(clearUserData());
    }
});

async function trim(cacheName) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - PAGE_LIMIT)).map((key) => cache.delete(key)));
}

/** Network first; on failure the visited copy, then the saved copy, then the fallback. */
async function networkFirst(event, cacheName, downloadsName, store, fallback) {
    const request = event.request;

    try {
        const response = await fetch(request);
        if (store && response.ok && response.status === 200 && !response.redirected && response.type === 'basic') {
            const copy = response.clone();
            event.waitUntil(
                caches
                    .open(cacheName)
                    .then((cache) => cache.put(request, copy))
                    .then(() => trim(cacheName)),
            );
        }
        return response;
    } catch {
        const cached =
            (await caches.match(request, { cacheName, ignoreVary: true })) ||
            (await caches.match(request, { cacheName: downloadsName, ignoreVary: true }));
        return cached || fallback();
    }
}

async function cacheFirst(request, cacheName) {
    const cached = await caches.match(request, { cacheName });
    if (cached) return cached;

    const response = await fetch(request);
    if (response.ok) {
        const cache = await caches.open(cacheName);
        await cache.put(request, response.clone());
    }
    return response;
}

async function staleWhileRevalidate(event, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(event.request);
    const network = fetch(event.request)
        .then((response) => {
            if (response.ok || response.type === 'opaque') cache.put(event.request, response.clone());
            return response;
        })
        .catch(() => cached);

    if (cached) {
        event.waitUntil(network);
        return cached;
    }
    return network;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    const sameOrigin = url.origin === self.location.origin;

    if (request.method !== 'GET') {
        if (sameOrigin && url.pathname === '/logout') {
            event.waitUntil(clearUserData());
        }
        return;
    }

    if (!sameOrigin) {
        if (url.hostname === 'fonts.bunny.net') event.respondWith(staleWhileRevalidate(event, RUNTIME));
        return;
    }

    if (url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request, SHELL));
        return;
    }

    // Media: only what the user saved for offline, otherwise straight to the network.
    if (url.pathname.startsWith('/storage/')) {
        event.respondWith(caches.match(request, { cacheName: DOWNLOADS_MEDIA, ignoreVary: true }).then((saved) => saved || fetch(request)));
        return;
    }

    const store = !NO_STORE.some((pattern) => pattern.test(url.pathname));
    const isInertia = request.headers.get('X-Inertia') === 'true';

    if (isInertia) {
        // Partial reloads carry only some props: never store them as the page.
        const partial = request.headers.has('X-Inertia-Partial-Data') || request.headers.has('X-Inertia-Partial-Component');
        event.respondWith(
            networkFirst(
                event,
                PAGES_DATA,
                DOWNLOADS_DATA,
                store && !partial,
                () => new Response('offline', { status: 503, headers: { 'X-Offline': '1', 'Content-Type': 'text/plain' } }),
            ),
        );
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            networkFirst(
                event,
                PAGES_HTML,
                DOWNLOADS_HTML,
                store,
                async () => (await caches.match(OFFLINE_URL, { cacheName: SHELL })) || new Response('Offline', { status: 503 }),
            ),
        );
    }
});
