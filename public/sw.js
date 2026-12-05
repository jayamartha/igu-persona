// Service worker minimal: aplikasi dapat dipasang; data personel TIDAK di-cache (selalu dari server).
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => self.clients.claim());
self.addEventListener('fetch', e => {
  if (e.request.mode === 'navigate') {
    e.respondWith(fetch(e.request).catch(() => new Response('<meta name=viewport content="width=device-width"><body style="font-family:sans-serif;padding:2rem;text-align:center"><h3>PERSONA</h3><p>Anda sedang offline. Sambungkan internet untuk absen dan melihat data.</p></body>', {headers: {'Content-Type': 'text/html'}})));
  }
});
