// Service worker: guarda a Rota do dia e o visual do site para o agente usar sem internet.
// Rota do dia: tenta a rede primeiro e, sem conexão, mostra a última versão salva.
// Arquivos de estilo, fontes e ícones: usa a cópia salva e atualiza quando der.
var CACHE = 'caminho-rota-v2';
var BASE = self.registration.scope;   // raiz do site

self.addEventListener('install', function (e) {
  // Já guarda a rota e o visual na instalação (com o login de quem está usando)
  e.waitUntil(caches.open(CACHE).then(function (c) {
    return Promise.all([
      'equipe/rota.php', 'assets/style.css', 'assets/fonts/lexend-400.woff2', 'assets/fonts/lexend-600.woff2', 'assets/fonts/lexend-700.woff2'
    ].map(function (p) {
      return fetch(BASE + p, { credentials: 'same-origin' }).then(function (r) { if (r.ok && !r.redirected) return c.put(BASE + p, r); }).catch(function () {});
    }));
  }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (ks) {
    return Promise.all(ks.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== location.origin) return;

  if (url.pathname.endsWith('/equipe/rota.php')) {
    e.respondWith(fetch(req).then(function (resp) {
      if (resp.ok && !resp.redirected) { var copia = resp.clone(); caches.open(CACHE).then(function (c) { c.put(req, copia); }); }
      return resp;
    }).catch(function () {
      return caches.match(req, { ignoreSearch: true });
    }));
    return;
  }
  if (url.pathname.indexOf('/assets/') !== -1) {
    e.respondWith(caches.match(req, { ignoreSearch: true }).then(function (hit) {
      var rede = fetch(req).then(function (resp) {
        if (resp.ok) { var copia = resp.clone(); caches.open(CACHE).then(function (c) { c.put(req, copia); }); }
        return resp;
      });
      return hit || rede;
    }));
  }
});
