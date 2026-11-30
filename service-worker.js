const CACHE_NAME = "bharat-explorer-offline-v2";
const OFFLINE_URL = new URL("offline.html", self.registration.scope).href;

// Cache only the public offline page.
self.addEventListener("install", (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.add(
                new Request(OFFLINE_URL, { cache: "reload" })
            );
        })
    );
});

self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) =>
                        key.startsWith("bharat-explorer-offline-") &&
                        key !== CACHE_NAME
                    )
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

// Use the network for pages. Show the offline page only if
// a GET navigation fails to reach the network.
self.addEventListener("fetch", (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (
        request.method !== "GET" ||
        request.mode !== "navigate" ||
        url.origin !== self.location.origin ||
        !url.href.startsWith(self.registration.scope)
    ) {
        return;
    }

    event.respondWith(
        fetch(request).catch(async () => {
            const cache = await caches.open(CACHE_NAME);
            return (await cache.match(OFFLINE_URL)) || Response.error();
        })
    );
});