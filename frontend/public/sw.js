/* Advocate Suite — static shell only. Never cache API/case payloads. */
const SHELL_CACHE = "advocate-suite-shell-v2";
const SHELL_URLS = [
  "/offline.html",
  "/manifest.webmanifest",
  "/icons/icon-192.png",
  "/icons/icon-512.png",
];

self.addEventListener("install", (event) => {
  event.waitUntil(
    caches.open(SHELL_CACHE).then((cache) => cache.addAll(SHELL_URLS)).then(() => self.skipWaiting())
  );
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== SHELL_CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", (event) => {
  const req = event.request;
  const url = new URL(req.url);

  if (req.method !== "GET") return;

  // Never cache authenticated API, Sanctum, or document downloads.
  if (
    url.pathname.startsWith("/api/") ||
    url.pathname.startsWith("/sanctum/") ||
    url.pathname.includes("/exports/") ||
    url.pathname.includes("/documents/")
  ) {
    return;
  }

  // Navigation: network-only; offline fallback is a public page with no chamber data.
  if (req.mode === "navigate") {
    event.respondWith(
      fetch(req).catch(() => caches.match("/offline.html") || Response.error())
    );
    return;
  }

  // Static assets only: cache-first for same-origin icons/manifest/offline page.
  if (SHELL_URLS.includes(url.pathname) || url.pathname.startsWith("/icons/")) {
    event.respondWith(
      caches.match(req).then(
        (cached) =>
          cached ||
          fetch(req).then((res) => {
            const copy = res.clone();
            caches.open(SHELL_CACHE).then((cache) => cache.put(req, copy));
            return res;
          })
      )
    );
  }
});
