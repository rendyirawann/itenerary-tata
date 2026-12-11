/*
 * Service worker Itenerary Tata.
 *
 * Hanya menangani notifikasi pengingat (Web Push) — sengaja TIDAK meng-cache
 * halaman agar token CSRF & data trip selalu segar.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (e) {
        payload = { title: 'Itenerary Tata', body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Itenerary Tata';
    const options = {
        body: payload.body || '',
        icon: payload.icon || '/android-chrome-192x192.png',
        badge: payload.badge || '/favicon-32x32.png',
        tag: payload.tag,
        data: payload.data || {},
        renotify: Boolean(payload.tag),
    };

    // Safari mewajibkan setiap push menampilkan notifikasi.
    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/trips';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if ('focus' in client) {
                    client.navigate(url);
                    return client.focus();
                }
            }
            return self.clients.openWindow(url);
        }),
    );
});
