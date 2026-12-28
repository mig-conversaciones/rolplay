/* Guarda el simulador para usarlo sin conexión. La primera línea la escribe scripts/build-offline.mjs. */
const BUILD = {"version":"4beaecfb2d","files":["./","assets/css/offline.css","assets/fonts/outfit.woff2","assets/images/favicon.png","assets/images/mark.webp","assets/images/sena.webp","assets/js/app.js","assets/js/casos/agro.js","assets/js/casos/comercio.js","assets/js/casos/industria.js","assets/js/casos/salud.js","assets/js/casos/transversal.js","assets/js/motor.js","assets/js/reporte.js","assets/js/vendor/jspdf.umd.min.js"]};
const CACHE = `rolplay-offline-${BUILD.version}`;

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(BUILD.files.map((file) => new Request(file, { cache: 'reload' })))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(caches.keys()
    .then((names) => Promise.all(names.filter((name) => name.startsWith('rolplay-offline-') && name !== CACHE).map((name) => caches.delete(name))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET' || !event.request.url.startsWith(self.registration.scope)) return;
  const wanted = event.request.mode === 'navigate' ? './' : event.request;
  event.respondWith(caches.open(CACHE).then((cache) => cache.match(wanted, { ignoreSearch: true })).then((hit) => hit ?? fetch(event.request)));
});
