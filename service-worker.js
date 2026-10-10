const EDIGIT_CACHE = "edigit-shop-v20260928-security";
const STATIC_ASSETS = ["./offline.html", "./img/icons/icon-192.png", "./img/icons/icon-512.png"];
const SCOPE_PATH = new URL(self.registration.scope).pathname;
self.addEventListener("install", (event) => {
  event.waitUntil(caches.open(EDIGIT_CACHE).then((cache) => cache.addAll(STATIC_ASSETS)).then(() => self.skipWaiting()));
});
self.addEventListener("activate", (event) => {
  event.waitUntil(caches.keys().then((keys) => Promise.all(
    keys.filter((key) => key.startsWith("edigit-shop-") && key !== EDIGIT_CACHE).map((key) => caches.delete(key))
  )).then(() => self.clients.claim()));
});
self.addEventListener("fetch", (event) => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== "GET" || url.origin !== self.location.origin || !url.pathname.startsWith(SCOPE_PATH)) return;
  const relative = url.pathname.slice(SCOPE_PATH.length);
  // Never cache accounts, API responses, orders, forms or dynamic HTML/prices.
  const isAsset = !url.search && !url.hash && /^(css|js|img|fonts)\//.test(relative) && /\.(css|js|png|jpe?g|webp|svg|woff2?|ttf|ico)$/.test(relative);
  if (!isAsset && request.mode !== "navigate") return;
  event.respondWith(fetch(request, {cache: "no-cache"}).then(async (response) => {
    if (isAsset && response.ok && !response.redirected && response.type === "basic" && !/no-store|private/i.test(response.headers.get("Cache-Control") || "")) {
      const cache = await caches.open(EDIGIT_CACHE);
      await cache.put(request, response.clone()).catch(() => {});
    }
    return response;
  }).catch(async () => {
    const cache = await caches.open(EDIGIT_CACHE);
    if (isAsset) return (await cache.match(request)) || Response.error();
    const offline = await cache.match(new URL("offline.html", self.registration.scope).href);
    return new Response(offline ? await offline.text() : "Connexion indisponible. Réessayez en ligne.", {
      status: 503, headers: {"Content-Type": "text/html; charset=utf-8", "Cache-Control": "no-store"}
    });
  }));
});

