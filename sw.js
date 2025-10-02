const CACHE_PREFIX = "pwa-pedidos";
const CACHE_VERSION = "v2";
const CACHE_NAME = `${CACHE_PREFIX}-${CACHE_VERSION}`;
const OFFLINE_URL = "/wp-content/plugins/pwa-modo-pedidos/offline.html";
const PRECACHE_URLS = [
  "/wp-admin/admin.php?page=modo-garcom-wc",
  OFFLINE_URL,
];

// Pré-carrega shell principal e modo offline
self.addEventListener("install", (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS)).catch((error) => {
      console.error("PWA Pedidos - falha ao pré-carregar cache", error);
    })
  );
});

// Limpa caches antigos e assume imediatamente o controle
self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys.map((key) => {
            if (key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME) {
              return caches.delete(key);
            }
            return Promise.resolve();
          })
        )
      )
      .then(() => self.clients.claim())
  );
});

// Estratégia de cache
self.addEventListener("fetch", (event) => {
  if (event.request.method !== "GET") {
    return;
  }

  const requestUrl = new URL(event.request.url);

  // Apenas manipula requests da mesma origem
  if (requestUrl.origin !== self.location.origin) {
    return;
  }

  // Dados dinâmicos do WooCommerce → sempre online
  if (
    requestUrl.pathname.includes("/wc-ajax/") ||
    requestUrl.pathname.includes("/wp-json/") ||
    requestUrl.pathname.includes("/wp-admin/admin-ajax.php")
  ) {
    event.respondWith(fetch(event.request));
    return;
  }

  // Navegação → Network First com fallback offline
  if (event.request.mode === "navigate") {
    event.respondWith(
      fetch(event.request)
        .then((response) => {
          if (response && response.status === 200) {
            const responseClone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, responseClone));
          }
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(event.request);
          if (cached) {
            return cached;
          }
          return caches.match(OFFLINE_URL);
        })
    );
    return;
  }

  // CSS e JS → Cache First
  if (/\.(css|js)$/i.test(requestUrl.pathname)) {
    event.respondWith(cacheFirst(event.request));
    return;
  }

  // Imagens e fontes → Cache First
  if (/\.(png|jpg|jpeg|gif|svg|webp|avif|woff2?|ttf|eot)$/i.test(requestUrl.pathname)) {
    event.respondWith(cacheFirst(event.request));
    return;
  }
});

function cacheFirst(request) {
  return caches.match(request).then((cachedResponse) => {
    if (cachedResponse) {
      return cachedResponse;
    }

    return fetch(request)
      .then((networkResponse) => {
        if (!networkResponse || networkResponse.status !== 200 || networkResponse.type !== "basic") {
          return networkResponse;
        }

        const responseClone = networkResponse.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));

        return networkResponse;
      })
      .catch(() => new Response(null, { status: 504, statusText: "Offline" }));
  });
}
