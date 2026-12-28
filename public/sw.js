// Service worker : un petit script que le navigateur garde en arrière-plan.
// Ici, il a un seul rôle : afficher hors-ligne.html quand il n'y a pas de réseau.
//
// Il ne garde aucune page du site. C'est voulu : les annonces et les messages sont privés,
// ils ne doivent pas rester sur le téléphone après une déconnexion.

// Après une modification de hors-ligne.html, changer ce numéro : l'ancienne copie sera remplacée.
const CACHE = 'voisins-2';
const PAGE = '/hors-ligne.html';

// 1. Installation : on garde une copie de la page "hors ligne"
self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE)
            .then(function (cache) { return cache.add(PAGE); })
            .then(function () { return self.skipWaiting(); })
    );
});

// 2. Activation : on supprime les copies des anciennes versions
self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (noms) {
            return Promise.all(noms.map(function (nom) {
                // "voisins-" : on ne touche pas aux copies d'un autre site ouvert sur la même adresse localhost
                if (nom.startsWith('voisins-') && nom !== CACHE) {
                    return caches.delete(nom);
                }
            }));
        })
    );
});

// 3. À chaque demande du navigateur
self.addEventListener('fetch', function (event) {
    // on s'occupe seulement des pages à lire, pas des images ni des formulaires envoyés
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') {
        return;
    }
    // la connexion avec Google passe toujours en direct, pour ne pas gêner ses vérifications
    if (new URL(event.request.url).pathname.startsWith('/connexion/google')) {
        return;
    }
    // la vraie page, ou la copie "hors ligne" si le réseau ne répond pas
    event.respondWith(
        fetch(event.request).catch(function () { return caches.match(PAGE); })
    );
});
