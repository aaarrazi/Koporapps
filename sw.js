// sw.js - Service Worker Kopor Barista PWA
const CACHE_NAME = 'kopor-admin-v2.0';

const PRECACHE_ASSETS = [
    'manifest.json',
    'icons/icon-192.png',
    'icons/icon-512.png',
    'icons/icon-512-maskable.png'
];

// 1. Install Event: Cache app shell
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch((err) => {
                console.warn('Pre-caching partial failure:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

// 2. Activate Event: Clean old caches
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
        }).then(() => self.clients.claim())
    );
});

// 3. Fetch Event: hanya tangani request same-origin.
//    - API  : Network-only (data sensitif & dinamis, JANGAN di-cache)
//    - PHP  : Network-first tanpa menyimpan respons (respons bisa berisi sesi login)
//    - asset statis (ikon/manifest): Stale-While-Revalidate
self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Bypass non-GET
    if (request.method !== 'GET') return;

    // Lewati request lintas domain (CDN Tailwind/Lucide, gambar eksternal, dsb.)
    if (url.origin !== self.location.origin) return;

    // API: network-only, tanpa cache. Fallback JSON saat offline.
    if (url.pathname.includes('/api/')) {
        event.respondWith(
            fetch(request).catch(() => new Response(
                JSON.stringify({ success: false, message: 'Offline mode' }),
                { headers: { 'Content-Type': 'application/json' } }
            ))
        );
        return;
    }

    // Halaman PHP dinamis: network-first, tidak menyimpan respons ke cache
    // agar halaman ber-sesi (dashboard admin) tidak bocor / basi.
    if (url.pathname.endsWith('.php')) {
        event.respondWith(
            fetch(request).catch(() => new Response(
                '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title></head><body style="font-family:system-ui;text-align:center;padding:40px"><h2>Anda sedang offline</h2><p>Sambungkan kembali ke internet lalu muat ulang halaman.</p></body></html>',
                { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }
            ))
        );
        return;
    }

    // Asset statis (icons, manifest): Stale-While-Revalidate
    event.respondWith(
        caches.match(request).then((cachedResponse) => {
            const fetchPromise = fetch(request).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200) {
                    const responseClone = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(request, responseClone);
                    });
                }
                return networkResponse;
            }).catch(() => null);

            return cachedResponse || fetchPromise;
        })
    );
});

// 4. Push Notification Event (Diterima dari Server Web Push / Push Service)
self.addEventListener('push', (event) => {
    let payload = {
        title: 'Pesanan Kopi Baru Masuk! ☕',
        body: 'Ada pesanan kopi baru dari meja rekan kantor.',
        icon: 'icons/icon-192.png',
        badge: 'icons/icon-192.png',
        url: 'admin.php',
        tag: 'kopor-new-order'
    };

    if (event.data) {
        try {
            const json = event.data.json();
            payload = Object.assign(payload, json);
        } catch (e) {
            try { payload.body = event.data.text() || payload.body; } catch (e2) {}
        }
    }

    const title = payload.title || 'Pesanan Kopi Baru Masuk! ☕';

    // Opsi "lengkap" untuk notifikasi heads-up (menimpa layar)
    const fullOptions = {
        body: payload.body,
        icon: payload.icon || 'icons/icon-192.png',
        badge: payload.badge || 'icons/icon-192.png',
        tag: payload.tag || 'kopor-new-order',
        renotify: true,
        requireInteraction: true,
        silent: false,
        vibrate: [300, 120, 300, 120, 300],
        timestamp: Date.now(),
        data: {
            url: payload.url || 'admin.php',
            timestamp: Date.now()
        },
        actions: [
            { action: 'open_order', title: 'Lihat Antrean' },
            { action: 'dismiss', title: 'Tutup' }
        ]
    };

    // Fallback minimal: dipakai bila browser menolak opsi lanjutan (mis. actions
    // tidak didukung). Ini memastikan notifikasi TETAP muncul, tidak gagal senyap.
    const minimalOptions = {
        body: payload.body,
        icon: payload.icon || 'icons/icon-192.png',
        badge: payload.badge || 'icons/icon-192.png',
        tag: payload.tag || 'kopor-new-order',
        data: { url: payload.url || 'admin.php' }
    };

    event.waitUntil((async () => {
        try {
            await self.registration.showNotification(title, fullOptions);
        } catch (e) {
            console.warn('showNotification (lengkap) gagal, pakai fallback:', e);
            try {
                await self.registration.showNotification(title, minimalOptions);
            } catch (e2) {
                console.error('showNotification gagal total:', e2);
            }
        }
    })());
});

// 5. Notification Click Event
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    if (event.action === 'dismiss') {
        return;
    }

    const targetUrl = (event.notification.data && event.notification.data.url) || 'admin.php';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (let client of windowClients) {
                if (client.url.includes('admin.php') && 'focus' in client) {
                    client.postMessage({ type: 'REFRESH_ORDERS' });
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});

// 6. Message Event (Komunikasi dari halaman admin.php ke Service Worker)
self.addEventListener('message', (event) => {
    if (!event.data) return;

    if (event.data.type === 'SHOW_NOTIFICATION') {
        const title = event.data.title || 'Kopor Barista Station';
        const options = Object.assign({
            icon: 'icons/icon-192.png',
            badge: 'icons/icon-192.png',
            vibrate: [250, 100, 250, 100, 250],
            tag: 'kopor-order-alert',
            renotify: true,
            data: { url: 'admin.php' }
        }, event.data.options || {});

        self.registration.showNotification(title, options);
    }
});
