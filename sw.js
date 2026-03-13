const CACHE_NAME = 'isdb-v1';
const OFFLINE_URL = '/school_app/auth/login.php';

// Ressources à mettre en cache au premier chargement
const PRECACHE = [
    '/school_app/auth/login.php',
    '/school_app/IMG/Logo cercle.png',
    '/school_app/IMG/Logo officiel.jpg',
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(PRECACHE))
    );
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    // Supprimer les anciens caches
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', event => {
    // Ne pas intercepter les requêtes POST (formulaires)
    if (event.request.method !== 'GET') return;

    event.respondWith(
        fetch(event.request)
            .then(response => {
                // Mettre en cache les réponses OK
                if (response && response.status === 200) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                }
                return response;
            })
            .catch(() => caches.match(event.request))
    );
});
