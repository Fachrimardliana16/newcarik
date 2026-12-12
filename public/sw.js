/* CARIK service worker — v3
 *
 * v1/v2 memakai cache-first untuk seluruh aset /build/. Karena nama berkas
 * ber-hash (app-XXXX.css), setiap build menghasilkan nama BARU, tetapi HTML
 * lama masih menunjuk nama lama yang tersimpan di cache — akibatnya perubahan
 * CSS tidak pernah terlihat di peramban yang sudah pernah membuka aplikasi.
 *
 * Sekarang: network-first untuk semuanya, cache hanya jaring pengaman offline.
 */
const CACHE = 'carik-v3';
const SHELL = ['/offline', '/manifest.webmanifest', '/icons/icon-192.png'];

self.addEventListener('install', (e) => {
    // Buang cache versi lama dan langsung ambil alih.
    e.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => caches.open(CACHE))
            .then((c) => c.addAll(SHELL))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
            .then(() => self.clients.matchAll({ type: 'window' }))
            .then((clients) => clients.forEach((c) => c.postMessage({ type: 'carik-reload' })))
    );
});

self.addEventListener('fetch', (e) => {
    const req = e.request;

    if (req.method !== 'GET' || new URL(req.url).origin !== self.location.origin) {
        return;
    }

    // Selalu ambil dari jaringan lebih dulu; cache hanya bila jaringan gagal.
    e.respondWith(
        fetch(req)
            .then((res) => {
                if (res && res.ok) {
                    const copy = res.clone();
                    caches.open(CACHE).then((c) => c.put(req, copy)).catch(() => {});
                }
                return res;
            })
            .catch(() =>
                caches.match(req).then((hit) => {
                    if (hit) return hit;

                    if (req.mode === 'navigate') {
                        return caches.match('/offline');
                    }

                    return new Response('', { status: 504, statusText: 'Luring' });
                })
            )
    );
});

// Halaman bisa meminta SW baru mengambil alih segera.
self.addEventListener('message', (e) => {
    if (e.data && e.data.type === 'carik-skip-waiting') {
        self.skipWaiting();
    }
});
