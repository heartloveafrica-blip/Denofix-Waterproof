
const CACHE_NAME = "denofix-waterproof-v1";

const FILES_TO_CACHE = [
    "/denofix-waterproof/",
    "/denofix-waterproof/index.php",
    "/denofix-waterproof/assets/css/style.css",
    "/denofix-waterproof/assets/js/main.js"
];

// Install service worker and cache essential files
self.addEventListener("install", event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(FILES_TO_CACHE))
            .catch(error => {
                console.log("Cache installation issue:", error);
            })
    );

    self.skipWaiting();
});

// Activate service worker and remove old caches
self.addEventListener("activate", event => {
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cacheName => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );

    self.clients.claim();
});

// Serve cached files when available
self.addEventListener("fetch", event => {

    // Only handle GET requests
    if (event.request.method !== "GET") {
        return;
    }

    // Do not cache admin pages or form submissions
    const requestUrl = new URL(event.request.url);

    if (requestUrl.pathname.includes("/admin/")) {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then(response => {
                // Cache successful same-origin responses
                if (
                    response &&
                    response.status === 200 &&
                    requestUrl.origin === self.location.origin
                ) {
                    const responseCopy = response.clone();

                    caches.open(CACHE_NAME).then(cache => {
                        cache.put(event.request, responseCopy);
                    });
                }

                return response;
            })
            .catch(() => {
                return caches.match(event.request)
                    .then(cachedResponse => {
                        if (cachedResponse) {
                            return cachedResponse;
                        }

                        // Show homepage if an uncached page is requested offline
                        if (event.request.mode === "navigate") {
                            return caches.match("/denofix-waterproof/");
                        }
                    });
            })
    );
});
