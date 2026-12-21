/* Meu Cash: deixa o app abrir sem internet (telas já visitadas) e instalar como aplicativo. */
var VERSION = 'mc-v1';
var SHELL = ['/offline.html', '/img/logo-icon.png', '/img/app-192.png'];

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(VERSION).then(function (cache) { return cache.addAll(SHELL); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') return;
    var url = new URL(req.url);

    // Páginas: tenta a internet; sem ela, usa a última versão guardada da tela (ou o aviso de sem internet).
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).then(function (res) {
            if (res.ok && url.origin === self.location.origin && /^\/(dashboard|sales\/create|products|caixa|estoque)/.test(url.pathname)) {
                var copy = res.clone();
                caches.open(VERSION).then(function (cache) { cache.put(req, copy); });
            }
            return res;
        }).catch(function () {
            return caches.match(req).then(function (hit) { return hit || caches.match('/offline.html'); });
        }));
        return;
    }

    // CSS, JS, fontes e imagens: usa o guardado e atualiza por trás.
    if (/\.(css|js|woff2?|png|svg|webp)$/.test(url.pathname) || /cdn\.jsdelivr\.net|fonts\.(googleapis|gstatic)\.com/.test(url.host)) {
        event.respondWith(caches.open(VERSION).then(function (cache) {
            return cache.match(req).then(function (hit) {
                var net = fetch(req).then(function (res) { if (res.ok || res.type === 'opaque') cache.put(req, res.clone()); return res; }).catch(function () { return hit; });
                return hit || net;
            });
        }));
    }
});
