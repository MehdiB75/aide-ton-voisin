// Aide ton voisin : les petits plus en JavaScript.
// Le site reste utilisable sans ce fichier : chaque partie améliore une page qui marche déjà.
//
// Sommaire : 1. flèche "haut de page"  2. j'aime  3. voir plus d'annonces
//            4. bouton "Carte" du téléphone  5. catégorie choisie
//            6. application  7. menus déroulants


// ---------- 1. La flèche "haut de page" ----------
// Elle apparaît quand on est descendu de plus d'un écran.

var fleche = document.querySelector('.remonter');

function afficherFleche() {
    // toggle(classe, condition) : ajoute la classe si la condition est vraie, l'enlève sinon
    fleche.classList.toggle('visible', window.scrollY > window.innerHeight);
}

// passive : on promet de ne pas bloquer le défilement, il reste fluide
window.addEventListener('scroll', afficherFleche, { passive: true });
afficherFleche();


// ---------- 2. Aimer une annonce sans recharger la page ----------

document.querySelectorAll('.form-like').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        // on empêche l'envoi normal du formulaire, qui rechargerait la page
        event.preventDefault();
        var bouton = form.querySelector('button');
        // pas de double clic pendant l'envoi
        bouton.disabled = true;

        // fetch envoie la même demande que le formulaire, en arrière-plan
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            // cet en-tête dit à AnnonceController::like de répondre en JSON
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (reponse) { return reponse.json(); })
            .then(function (resultat) {
                // resultat ressemble à { aime: true, total: 5 }
                bouton.setAttribute('aria-pressed', resultat.aime);
                bouton.querySelector('.total').textContent = resultat.total;
                bouton.disabled = false;
                bouton.focus();
            })
            // en cas de souci (déconnexion par exemple), on envoie le formulaire normalement
            .catch(function () { form.submit(); });
    });
});


// ---------- 3. "Voir plus d'annonces" ----------
// Toutes les annonces sont dans la page. On cache celles qui dépassent, et le bouton en montre d'autres.

var liste = document.querySelector('[data-par-page]');

if (liste) {
    var cartes = Array.from(liste.children);
    var parPage = Number(liste.dataset.parPage);
    var visibles = parPage;
    var voirPlus = document.querySelector('.voir-plus');

    var afficherCartes = function () {
        cartes.forEach(function (carte, numero) {
            carte.hidden = numero >= visibles;
        });
        // plus rien à montrer : le bouton disparaît
        voirPlus.hidden = visibles >= cartes.length;
    };

    voirPlus.addEventListener('click', function () {
        var premiere = cartes[visibles];
        visibles += parPage;
        afficherCartes();
        // au clavier, on continue à partir de la première annonce ajoutée
        premiere.querySelector('.carte-titre a').focus({ preventScroll: true });
    });

    afficherCartes();
}


// ---------- 4. Le bouton "Carte" du téléphone ----------
// Il ouvre et ferme la carte de Paris, au-dessus de la liste des annonces.

var boutonCarte = document.querySelector('.bouton-carte');

if (boutonCarte) {
    var carteParis = document.getElementById('carte');

    boutonCarte.addEventListener('click', function () {
        // toggle renvoie true si la classe vient d'être ajoutée, donc si la carte est ouverte
        var ouverte = carteParis.classList.toggle('ouvert');
        // les deux textes, déjà traduits, sont dans la page : data-ouvrir et data-fermer
        // aria-expanded prévient les lecteurs d'écran
        boutonCarte.setAttribute('aria-expanded', ouverte);
        boutonCarte.querySelector('span').textContent = ouverte ? boutonCarte.dataset.fermer : boutonCarte.dataset.ouvrir;
        if (ouverte) {
            carteParis.scrollIntoView();
        }
    });
}


// ---------- 5. La catégorie choisie ----------
// Sur téléphone, les catégories défilent sur une ligne : on amène celle qui est choisie à l'écran.

var choisie = document.querySelector('.puces [aria-current]');

if (choisie) {
    choisie.parentNode.scrollLeft = choisie.offsetLeft - 20;
}


// ---------- 6. L'application ----------
// sw.js tourne en arrière-plan et affiche une page claire quand il n'y a pas de réseau.
// Le navigateur l'accepte seulement en https, ou sur localhost.

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').catch(function (erreur) {
        // le site marche quand même sans lui
        console.warn('Service worker', erreur);
    });
}


// ---------- 7. Les menus des langues et du profil ----------
// Ils s'ouvrent sans JavaScript. Ici, on les ferme avec Échap, en cliquant ailleurs ou en choisissant un lien.

document.querySelectorAll('.deroulant').forEach(function (menu) {
    document.addEventListener('click', function (event) {
        if (!menu.contains(event.target) || event.target.closest('a')) {
            menu.open = false;
        }
    });
    menu.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
});
