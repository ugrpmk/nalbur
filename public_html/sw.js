// Statik dosyaları önbelleğe alır; sayfalar her zaman ağdan gelir (veriler güncel kalsın).
const CACHE = 'nalbur-v11';
const STATIC = [
    '/assets/vendor/bootstrap/bootstrap.min.css',
    '/assets/vendor/bootstrap/bootstrap.bundle.min.js',
    '/assets/vendor/icons/icons.svg',
    '/assets/css/app.css',
    '/assets/js/app.js',
    '/assets/cevrimdisi.html',
];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(CACHE).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (e) => {
    const url = new URL(e.request.url);
    // İnternet yokken açılan sayfa: tarayıcının hata sayfası yerine kendi uyarımız
    if (e.request.mode === 'navigate' && e.request.method === 'GET' && navigator.onLine === false) {
        e.respondWith(fetch(e.request).catch(() => caches.match('/assets/cevrimdisi.html')));
        return;
    }
    if (e.request.method !== 'GET' || url.origin !== location.origin || !url.pathname.startsWith('/assets/')) {
        return;
    }
    e.respondWith(
        fetch(e.request)
            .then((res) => {
                const copy = res.clone();
                caches.open(CACHE).then((c) => c.put(e.request, copy));
                return res;
            })
            .catch(() => caches.match(e.request, { ignoreSearch: true }))
    );
});

// Tarayıcı / telefon bildirimleri
self.addEventListener('push', (e) => {
    let data = {};
    try { data = e.data ? e.data.json() : {}; } catch (_) { data = { body: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(data.title || 'Bildirim', {
        body: data.body || '',
        icon: '/uygulama-ikonu/192.png',
        badge: '/uygulama-ikonu/192.png',
        tag: data.tag || undefined,
        renotify: !!data.tag,
        data: { url: data.url || '/bildirimler' },
    }));
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = new URL(e.notification.data?.url || '/', self.location.origin).href;
    e.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
            for (const c of list) {
                if (c.url.startsWith(self.location.origin) && 'focus' in c) {
                    c.navigate(url);
                    return c.focus();
                }
            }
            return self.clients.openWindow(url);
        })
    );
});
