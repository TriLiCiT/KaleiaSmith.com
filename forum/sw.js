// Kaleia's Community: shows phone alerts, and opens the right page when one is tapped.
// It caches nothing: the community is private, so pages always come fresh from the server.

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));

self.addEventListener('push', event => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { body: event.data ? event.data.text() : '' };
    }
    const options = {
        body: data.body || '',
        icon: 'assets/app-icon-192.png',
        badge: 'assets/badge-96.png',
        data: { url: data.url || './' },
    };
    if (data.tag) {
        // One alert per topic: a newer reply replaces the older alert, and still buzzes.
        options.tag = data.tag;
        options.renotify = true;
    }
    event.waitUntil(self.registration.showNotification(data.title || "Kaleia's Community", options));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    let url = new URL((event.notification.data && event.notification.data.url) || './', self.registration.scope);
    if (url.origin !== self.location.origin) {
        url = new URL('./', self.registration.scope); // only ever open the community itself
    }
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const win of windows) {
            if (win.url.startsWith(self.registration.scope)) {
                try {
                    await win.focus();
                    await win.navigate(url.href);
                    return;
                } catch (e) {
                    break; // that window can't be steered: open a fresh one instead
                }
            }
        }
        return self.clients.openWindow(url.href);
    })());
});
