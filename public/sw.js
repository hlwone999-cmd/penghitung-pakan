/*
 * Service worker FeedFormulation.
 * - Aset build (/build/, berhash) & ikon: cache-first (tidak pernah berubah isinya).
 * - Halaman (navigasi): selalu dari jaringan agar data & sesi login selalu terbaru;
 *   bila offline tampilkan /offline.html.
 * - Permintaan lain (API, POST, unduhan PDF/Excel) tidak disentuh.
 */
const VERSI = 'ff-v1';
const CACHE_STATIS = `${VERSI}-statis`;
const HALAMAN_OFFLINE = '/offline.html';
const PRA_CACHE = [HALAMAN_OFFLINE, '/icons/icon-192.png', '/icons/favicon.svg', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_STATIS).then((c) => c.addAll(PRA_CACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSI)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(HALAMAN_OFFLINE)));
        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                if (res.ok) {
                    const salinan = res.clone();
                    caches.open(CACHE_STATIS).then((c) => c.put(req, salinan));
                }
                return res;
            })),
        );
    }
});
