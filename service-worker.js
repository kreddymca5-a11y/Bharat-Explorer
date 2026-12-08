"use strict";

/*
 * Bharat Explorer
 * Progressive Web Application Service Worker
 *
 * Only public offline content is stored.
 * Authenticated pages and private user data
 * are not stored in the service worker cache.
 */


// ==========================================
// 1. CACHE CONFIGURATION
// ==========================================

const CACHE_PREFIX = "bharat-explorer-offline-";

const CACHE_VERSION = "v4";

const CACHE_NAME = CACHE_PREFIX + CACHE_VERSION;

const APP_SCOPE = self.registration.scope;

const OFFLINE_URL = new URL(
    "offline.html",
    APP_SCOPE
).href;


// ==========================================
// 2. PUBLIC OFFLINE RESOURCES
// ==========================================

const OFFLINE_RESOURCES = [
    OFFLINE_URL
];


// ==========================================
// 3. SERVICE WORKER INSTALLATION
// ==========================================

self.addEventListener("install", (event) => {

    event.waitUntil(

        (async () => {

            const cache = await caches.open(
                CACHE_NAME
            );

            const requests = OFFLINE_RESOURCES.map(
                url => new Request(url, {
                    cache: "reload",
                    credentials: "omit"
                })
            );

            for (const request of requests) {

                const response = await fetch(request, {
                    redirect: "error"
                });

                const contentType =
                    response.headers.get("Content-Type") || "";

                if (
                    !response.ok ||
                    response.redirected ||
                    response.url !== OFFLINE_URL ||
                    !contentType.toLowerCase().includes("text/html")
                ) {
                    throw new Error(
                        "Invalid offline page response."
                    );
                }

                const html = await response.clone().text();

                if (
                    !html.includes('id="connectionStatus"') ||
                    !html.includes('id="retryButton"')
                ) {
                    throw new Error(
                        "Offline page validation failed."
                    );
                }

                await cache.put(request, response);

            }

            console.log(
                "[Bharat Explorer] Offline cache installed."
            );

        })()

    );

});


// ==========================================
// 4. SERVICE WORKER ACTIVATION
// ==========================================

self.addEventListener("activate", (event) => {

    event.waitUntil(

        (async () => {

            const cacheNames = await caches.keys();

            const outdatedCaches = cacheNames.filter(
                name =>
                    name.startsWith(CACHE_PREFIX) &&
                    name !== CACHE_NAME
            );

            await Promise.all(

                outdatedCaches.map(
                    name => caches.delete(name)
                )

            );

            await self.clients.claim();

            console.log(
                "[Bharat Explorer] Service worker activated."
            );

        })()

    );

});


// ==========================================
// 5. CONTROLLED APPLICATION UPDATES
// ==========================================

self.addEventListener("message", (event) => {

    if (
        event.data &&
        event.data.type === "SKIP_WAITING"
    ) {

        event.waitUntil(
            self.skipWaiting()
        );

    }

});


// ==========================================
// 6. OFFLINE FALLBACK RESPONSE
// ==========================================

async function getOfflineResponse() {

    try {

        const cache = await caches.open(
            CACHE_NAME
        );

        const cachedResponse = await cache.match(
            OFFLINE_URL
        );

        if (cachedResponse) {

            return cachedResponse;

        }

    } catch (error) {

        console.warn(
            "[Bharat Explorer] Offline cache unavailable."
        );

    }

    return new Response(

        `<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport"
                  content="width=device-width, initial-scale=1">
            <title>Bharat Explorer - Offline</title>
        </head>
        <body style="
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 30px;
            background: #f2f5f9;
            color: #173b63;
        ">
            <h1>Bharat Explorer</h1>

            <h2>You are offline</h2>

            <p>
                Please reconnect to the internet
                and try again.
            </p>

            <button onclick="location.reload()">
                Try Again
            </button>
        </body>
        </html>`,

        {
            status: 503,

            statusText: "Service Unavailable",

            headers: {
                "Content-Type": "text/html; charset=UTF-8",
                "Cache-Control": "no-store"
            }
        }

    );

}


// ==========================================
// 7. NETWORK-FIRST NAVIGATION
// ==========================================

async function handleNavigation(request) {

    try {

        // Always request a fresh page from the server.
        // Do not store authenticated PHP responses.

        return await fetch(request, {
            cache: "no-store"
        });

    } catch (error) {

        // Show only the public offline page
        // when the network is unavailable.

        return await getOfflineResponse();

    }

}


// ==========================================
// 8. FETCH EVENT HANDLING
// ==========================================

self.addEventListener("fetch", (event) => {

    const request = event.request;

    const url = new URL(request.url);


    // Ignore POST, PUT, DELETE and other
    // non-GET requests.

    if (request.method !== "GET") {

        return;

    }


    // Ignore external websites and APIs.

    if (url.origin !== self.location.origin) {

        return;

    }


    // Ignore requests outside this application.

    if (!url.href.startsWith(APP_SCOPE)) {

        return;

    }


    // Only handle page navigation requests.

    if (request.mode !== "navigate") {

        return;

    }


    // Use the network first.
    // Never cache the returned PHP page.

    event.respondWith(

        handleNavigation(request)

    );

});