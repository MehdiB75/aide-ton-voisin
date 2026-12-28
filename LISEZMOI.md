# Aide ton voisin

Site d'entraide gratuite entre voisins parisiens. Projet de fin de formation de Mehdi BCHINI (2023), modernisé en 2026.

PHP 7.4 ou plus, Symfony 5.4, Doctrine, MySQL, Twig, Bootstrap 4, EasyAdmin 3.

## Installer sur le Mac, avec MAMP

1. Dans `/Applications/MAMP/htdocs`, renommer l'ancien dossier `voisins` en `voisins-ancien`, puis y mettre ce dossier `voisins`. Ne pas copier l'un dans l'autre : des fichiers supprimés resteraient.
2. Pour garder l'historique Git : `cp -R voisins-ancien/.git voisins/`
3. Démarrer MAMP (MySQL sur le port 8889), puis dans le Terminal :

```
cd /Applications/MAMP/htdocs/voisins
php -v
```

Il faut PHP 7.4 ou plus. Si le Mac affiche une version plus ancienne, remplacer `php` par celui de MAMP dans toutes les commandes, par exemple `/Applications/MAMP/bin/php/php7.4.33/bin/php` (le numéro dépend de MAMP).

Pour partir d'une base neuve avec des données fictives, sans toucher à l'ancienne, créer un fichier `.env.local` contenant :

```
DATABASE_URL="mysql://root:root@127.0.0.1:8889/voisins_demo?serverVersion=5.7&charset=utf8mb4"
```

Puis :

```
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console app:donnees-demo
php -d upload_max_filesize=8M -d post_max_size=10M -S localhost:8000 -t public
```

Les deux options `-d` autorisent les photos jusqu'à 8 Mo.

Le site est sur http://localhost:8000. Comptes de démonstration, mot de passe `voisins2023` :

- `admin@example.com` : administrateur (http://localhost:8000/admin)
- `farid@example.com` : membre

`app:donnees-demo` ajoute 20 membres, 1 administrateur et 37 annonces, tous fictifs, avec 40 photos, des likes et quelques conversations. La commande n'efface rien : si le site est déjà installé, elle complète seulement les membres de démonstration (adresses en `@example.com`).

## Le bouton « Essayer la démo »

Il permet aux recruteurs de tester le site sans s'inscrire : un clic les connecte au compte de Farid, partagé entre tous les visiteurs. Le bandeau en haut de page permet ensuite de passer à Suzanne, qui a échangé avec Farid : on voit la même conversation des deux côtés. Il est éteint par défaut. Pour l'allumer, ajouter dans `.env.local` :

```
DEMO_ACTIVE=1
```

puis lancer `php bin/console cache:clear`. Le bouton apparaît sur l'accueil et la page de connexion, avec un bandeau « Site de démonstration » en haut de chaque page. Le mot de passe des comptes partagés ne peut pas être changé.

Sur le site en ligne, le plus simple est de lancer `php bin/mise-en-ligne.php` en SSH : le script demande les réglages de la base, installe le site et remplit la démo. Pour une mise à jour : `git pull`, puis le même script. Il reste alors les étapes 2 et 3. À la main, dans cet ordre :

1. Remplir le site : `php bin/console app:donnees-demo`. Les membres fictifs reçoivent un mot de passe au hasard, et aucun administrateur fictif n'est créé : `voisins2023` n'y marche pas.
2. S'inscrire sur le site avec sa propre adresse, puis se donner l'administration : `php bin/console app:nommer-admin adresse@exemple.fr`
3. Chez l'hébergeur, créer une tâche planifiée (« cron ») chaque nuit, avec les vrais chemins :

```
0 4 * * * php /chemin/du/site/bin/console app:donnees-demo --remise-a-zero --no-interaction
```

**Attention :** `--remise-a-zero` efface tous les membres, leurs annonces, leurs messages et leurs photos. Seuls les administrateurs nommés à l'étape 2 et leurs annonces restent. La commande refuse de tourner sans `DEMO_ACTIVE=1`. Sur le Mac, ne pas la lancer sur une base à garder.

| Fichier | Rôle |
| --- | --- |
| `src/Service/Demo.php` | dit si la démo est allumée, et quels comptes sont partagés (liste `PROFILS`) |
| `src/Controller/DemoController.php` | connecte le visiteur quand il clique |
| `templates/layout/_demo.html.twig` | le bouton |
| `templates/layout/_bandeau_demo.html.twig` | le bandeau |
| `src/Command/DonneesDemoCommand.php` | les données fictives et la remise à zéro |

## Mettre à jour un site déjà installé

```
php bin/console doctrine:migrations:migrate
php bin/console app:donnees-demo
```

La migration ajoute deux tables (`message`, `annonce_like`) et une colonne `photo` pour les membres et les annonces. Les comptes et les annonces déjà en base ne changent pas.

Le dossier `vendor` est fourni. Après un téléchargement depuis GitHub, il faut le recréer avec `composer install`.

## Tests

```
php bin/console doctrine:database:create --env=test
php bin/phpunit
```

La base de test, `voisins_test`, est effacée à chaque lancement. La base du site n'est pas touchée.

## Ce qui a changé

**Sécurité**
- `src/Security/Voter/AnnonceVoter.php` : seul l'auteur d'une annonce, ou un administrateur, peut la modifier ou la supprimer. Avant, il suffisait de changer le numéro dans l'adresse.
- Bibliothèques mises à jour : `composer audit` signalait 147 failles, il en reste 23, toutes dans Twig. Les corriger demande une version plus récente de PHP.
- Mot de passe de 8 caractères minimum. Un membre créé dans l'administration a maintenant un mot de passe chiffré.
- `.env` ne contient plus d'identifiants : les vrais vont dans `.env.local`, que Git ignore.

- Photos : `src/Service/PhotoManager.php` redessine chaque image et lui donne un nom au hasard. Le fichier envoyé n'est jamais gardé, ce qui écarte les fichiers piégés et efface le lieu de prise de vue.
- Messagerie : un membre ne peut ouvrir que ses propres conversations (`MessageController`).

**Bugs corrigés**
- Installation : la colonne `slug` était ajoutée deux fois, ce qui bloquait la création de la base. Une nouvelle migration la supprime.
- S'inscrire avec un e-mail déjà utilisé affiche un message clair.
- La page Contact affiche son formulaire, et l'e-mail part tout de suite.
- Les catégories mènent à leurs annonces.

**Nouveau**
- Recherche par mots, par arrondissement et par catégorie (`AnnonceRepository::search`), avec la carte de Paris (`templates/layout/_plan.html.twig`).
- Messagerie entre membres, seul moyen de contacter l'auteur d'une annonce : aucun e-mail n'est affiché, avec le nombre de messages non lus dans le menu. Un nouveau message apparaît au chargement d'une page, pas en direct.
- Likes sur les annonces des autres membres, à retrouver dans « Mes favoris ».
- Photo de profil et photo d'annonce, rangées dans `public/uploads` (ignoré par Git). Penser à sauvegarder ce dossier avec la base de données.
- Flèche pour remonter en haut de page (`public/assets/js/app.js`).
- Logo redessiné : les deux mains d'origine, simplifiées (`logo.svg`), et une version pour l'onglet (`favicon.svg`), dans `public/assets/img`.
- Nouveau design, pêche #FBD9C6, bleu ciel #A9DAF2 et brun #8A4B3A, police Rubik. Le site tutoie partout.
- L'accueil montre les 4 dernières annonces à tout le monde, sans la description ni l'e-mail. Pour les lire, il faut être membre.
- Inscription et connexion avec Google, en option (`GoogleController`, `GoogleConnexion`).
- Menu en bas de l'écran sur téléphone (`templates/layout/_menu_mobile.html.twig`).
- Une annonce sans photo affiche l'illustration de sa catégorie.
- Site et administration en quatre langues, page de mentions légales, pages d'erreur.
- Commande de données fictives et 58 tests automatisés.

**Supprimé, car inutilisé ou en double**
- `AdminController` et `CategoryType` (remplacés par EasyAdmin), `UserController`, `Annonce1Type`, les modèles Twig liés et les fichiers Docker.

## Photos de démonstration

Elles sont dans le dossier `demo`. Les portraits sont générés par une IA (collection faker-js, licence CC0) : ces personnes n'existent pas. Quinze photos d'annonces viennent de Flickr, sous licence CC BY 2.0 : leurs auteurs sont cités dans les mentions légales, à garder tant que ces photos sont affichées. Les quatre autres sont celles du site d'origine.

Les illustrations (immeubles, catégories) ont été dessinées pour ce site avec l'aide d'une IA. La tasse de café est sous licence CC0.

## Connexion avec Google (facultatif)

Tant que les identifiants manquent, le bouton « Continuer avec Google » est caché et le reste du site fonctionne.

1. Sur https://console.cloud.google.com/auth/overview, créer un projet, puis cliquer sur « Get started » : nom du site, e-mail, audience « External ».
2. Dans « Clients », créer un client de type « Web application » avec cette adresse de redirection, à la lettre près : `http://localhost:8000/connexion/google/retour`
3. Copier les deux valeurs dans `.env.local` (Google ne montre le secret en entier qu'une fois) :

```
GOOGLE_CLIENT_ID="..."
GOOGLE_CLIENT_SECRET="..."
```

4. Lancer `php bin/console cache:clear`.

Ne jamais mettre le secret dans `.env`, dans un zip ou sur GitHub : `.env.local` est ignoré par Git. En cas de fuite, créer un nouveau secret dans la console et supprimer l'ancien.

Ouvrir le site avec `localhost` et non `127.0.0.1`, sinon Google refuse (« redirect_uri_mismatch »). À la mise en ligne, ajouter l'adresse du vrai site, en https, dans le même client, et cliquer sur « Publish app » dans « Audience ».

Un membre qui a déjà un compte avec un mot de passe relie Google depuis « Mon compte ». Si la connexion échoue, la raison est dans `var/log/dev.log`, à la ligne « Connexion Google ».

## L'application

Le site s'installe comme une application : icône sur l'écran d'accueil, ouverture en plein écran. Il n'y a rien à compiler et pas de magasin d'applications.

| Fichier | Rôle |
| --- | --- |
| `public/manifest.webmanifest` | le nom, les couleurs et les icônes |
| `public/sw.js` | affiche une page claire quand il n'y a pas de réseau |
| `public/hors-ligne.html` | cette page ; après une modification, changer le numéro de `CACHE` dans `sw.js` |
| `public/assets/img/app/` | les icônes |

- Sur le Mac : ouvrir http://localhost:8000 dans Chrome, puis cliquer sur l'icône d'installation à droite de la barre d'adresse.
- Sur téléphone : le site doit d'abord être en ligne, en https. Sur Android, dans Chrome : menu, puis « Installer l'application » ou « Ajouter à l'écran d'accueil ». Sur iPhone, dans Safari : Partager, puis « Sur l'écran d'accueil ».

Aucune annonce et aucun message ne sont gardés sur le téléphone : l'application a besoin du réseau.

## Les langues

Le site existe en anglais, espagnol, catalan et français. Il s'ouvre dans la langue du navigateur, ou en anglais si cette langue n'est pas proposée. Le visiteur peut en changer en haut de chaque page ; son choix est gardé un an dans un cookie. Pour envoyer un lien dans une langue précise, ajouter `?lang=es` (ou `en`, `ca`, `fr`) à l'adresse.

| Fichier | Rôle |
| --- | --- |
| `translations/messages.*.yaml` | les textes du site et de l'administration |
| `translations/validators.*.yaml` | les messages d'erreur des formulaires |
| `translations/contenu.*.yaml` | les catégories et les annonces d'exemple |
| `src/EventListener/LangueListener.php` | choisit la langue de chaque page |
| `templates/layout/_langues.html.twig` | le menu des langues |

- Le français est écrit dans le code et sert de repère : `{{ 'Publier'|trans }}`. Si un texte français change dans une page, changer aussi la partie gauche de sa ligne dans les trois fichiers, sinon il s'affiche en français partout.
- Les annonces et les messages des vrais membres restent dans la langue de leur auteur. Seuls ceux d'exemple sont traduits ; la recherche les trouve dans la langue de la page.
- Après une modification : `php bin/console cache:clear`.
- La page `public/hors-ligne.html` contient ses propres traductions.

## Où modifier le design

| Pour changer... | Ouvrir |
| --- | --- |
| une couleur, partout à la fois | `public/assets/css/voisins.css`, partie 1 (`:root`) |
| la taille ou la place d'un élément | `public/assets/css/voisins.css` : le sommaire est en haut du fichier |
| le menu, le pied de page | `templates/layout/` |
| le menu sous la photo de profil | `templates/layout/_menu_profil.html.twig` |
| la page d'accueil | `templates/home/index.html.twig` |
| la carte d'une annonce | `templates/annonce/_carte.html.twig` |
| l'icône ou l'illustration d'une catégorie | `src/Twig/AppExtension.php`, liste `CATEGORIES` |
| les effets (likes, flèche, bouton « Carte ») | `public/assets/js/app.js` |

`jquery.slim.min.js` et `bootstrap.bundle.js` ne sont plus chargés : le nouveau design n'en a pas besoin. Bootstrap sert encore pour le style (`bootstrap.min.css`).

## Avant une mise en ligne

- PHP doit avoir les extensions `gd` et `exif`, avec `upload_max_filesize` à 8 Mo ou plus.
- Les photos sont dans un dossier public : une personne qui connaît leur adresse exacte peut les ouvrir sans compte.
- Dans `.env.local` : `APP_ENV=prod`, un `APP_SECRET` au hasard, la base de données et le `MAILER_DSN` de l'hébergeur.
- Ajouter `HEBERGEUR="nom et adresse"` dans `.env.local` : il s'affiche dans les mentions légales.
- Vérifier l'adresse `contact_email` dans `config/services.yaml`.
- Le dossier à publier est `public`.

## Référencement (SEO)

Google ne peut lire que les pages ouvertes à tous : accueil, concept, inscription, contact et mentions légales. Leur liste est dans `src/Controller/SeoController.php`.

| Quoi | Où |
| --- | --- |
| Titre et description propres à chaque page | blocs `title` et `description` en haut de chaque modèle Twig |
| Adresse officielle (`canonical`), aperçu de partage (`og:`), `noindex` sur les pages privées | `templates/base.html.twig` |
| `sitemap.xml` (liste des pages) et `robots.txt` (consignes aux robots) | `SeoController` et `templates/seo/` |
| Nom du site pour Google (données structurées) | `templates/home/index.html.twig` |
| Image de partage | `public/assets/img/partage.jpg` |
| Compression et mise en cache | `public/.htaccess` (Apache seulement) |

Avec `php -S`, le sitemap se voit à l'adresse `http://localhost:8000/index.php/sitemap.xml`. Chez un hébergeur Apache, ce sera `/sitemap.xml`.

À la mise en ligne : passer en `APP_ENV=prod` (sinon Symfony interdit l'indexation), activer HTTPS, puis déclarer le site et son sitemap dans Google Search Console.
