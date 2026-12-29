// Minimal service worker: lets the till be installed on a tablet. It does not cache sales data: a till must never show stale money.
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
