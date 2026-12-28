# Aide ton voisin

**English** · [Español](#español) · [Català](#català) · [Français](#français)

A website where neighbours in Paris help each other for free: lending a drill, looking after a cat, going over a maths lesson. The name means "Help your neighbour". Built with Symfony, first as a final training project in 2023, then modernised in 2026. It covers Paris today, and Barcelona is next.

![Home page: search bar and illustration of a Paris building](screenshots/home.jpg)

## Features

- Search by keyword, category and district, with a clickable map of Paris
- Listings with photos and likes, and a page with your favourites
- Private messages between members, so that no email address is ever shown
- Sign-up with an email address, or with Google if you add your own keys
- Optional demo mode: one click to try the site without signing up, with the data reset every night
- Admin area for listings, categories and members
- In English, Spanish, Catalan and French, chosen from the browser's language or from the menu
- Can be installed on a phone like an app
- Automated tests for access rights, messages, search, languages and sign-in

## Screenshots

| Listings and map | A listing |
| --- | --- |
| ![Listings with category filters and the map of Paris](screenshots/search.jpg) | ![A listing for a maths lesson, with a button to send a message](screenshots/ad.jpg) |

| Messages | On a phone, in four languages |
| --- | --- |
| ![A conversation between two neighbours](screenshots/messages.jpg) | ![The home page on a phone in English, Spanish, Catalan and French](screenshots/phone-languages.jpg) |

## Run it

You need PHP 7.4 or later, Composer and MySQL.

1. Download the files, then install the libraries:

   ```
   composer install
   ```

2. Create a file named `.env.local` with the address of your own database:

   ```
   DATABASE_URL="mysql://user:password@127.0.0.1:3306/voisins?serverVersion=5.7&charset=utf8mb4"
   ```

3. Create the database, add the sample data and start the site:

   ```
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   php bin/console app:donnees-demo
   php -d upload_max_filesize=8M -d post_max_size=10M -S localhost:8000 -t public
   ```

Open http://localhost:8000. Two sample accounts exist only on your copy, with the password `voisins2023`: `farid@example.com` (member) and `admin@example.com` (administrator).

To show the "Try the demo" button, add `DEMO_ACTIVE=1` to `.env.local`. The details are in `LISEZMOI.md`.

To run the tests, which use a separate database:

```
php bin/console doctrine:database:create --env=test
php bin/phpunit
```

## Files

- `src/`: the PHP code (pages, forms, access rights, photos, messages)
- `templates/`: the pages, in Twig
- `translations/`: the English, Spanish and Catalan texts. The French ones are in the code
- `public/assets/`: styles, scripts and images
- `migrations/`: the changes to the database
- `tests/`: the automated tests
- `demo/`: the photos for the sample data
- `LISEZMOI.md`: a more detailed guide, in French

**Built with:** PHP, Symfony 5.4, Doctrine, MySQL, Twig, Bootstrap 4, EasyAdmin 3 and JavaScript.

The members and listings are fictional. The portraits were generated with AI and the illustrations drawn with its help. Fifteen listing photos come from Flickr (CC BY 2.0); their authors are credited on the site's legal notice page.

---

## Español

Sitio web de ayuda gratuita entre vecinos de París: prestar un taladro, cuidar de un gato, repasar matemáticas. Búsqueda por palabra, categoría y distrito con un mapa de París, anuncios con fotos, mensajes privados entre miembros y panel de administración. Hecho con Symfony, PHP y MySQL, en cuatro idiomas, con pruebas automatizadas. Los pasos para instalarlo están en [Run it](#run-it). Los miembros y los anuncios son ficticios.

## Català

Lloc web d'ajuda gratuïta entre veïns de París: deixar un trepant, cuidar un gat, repassar matemàtiques. Cerca per paraula, categoria i districte amb un mapa de París, anuncis amb fotos, missatges privats entre membres i tauler d'administració. Fet amb Symfony, PHP i MySQL, en quatre idiomes, amb proves automatitzades. Els passos per instal·lar-lo són a [Run it](#run-it). Els membres i els anuncis són ficticis.

## Français

Site d'entraide gratuite entre voisins parisiens : prêter une perceuse, garder un chat, réviser les maths. Recherche par mot, catégorie et arrondissement avec un plan de Paris, annonces avec photos, messages privés entre membres et espace d'administration. Fait avec Symfony, PHP et MySQL, en quatre langues, avec des tests automatisés. Le guide d'installation détaillé est dans [LISEZMOI.md](LISEZMOI.md). Les membres et les annonces sont fictifs.
