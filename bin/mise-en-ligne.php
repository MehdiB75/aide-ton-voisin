<?php

/*
 * Installe la démo chez un hébergeur, ou la met à jour. À lancer sur le serveur, en SSH :
 *
 *     php bin/mise-en-ligne.php
 *
 * La première fois, le script demande les réglages de la base de données et les écrit dans
 * .env.local, un fichier que Git ignore. Les fois suivantes, il ne demande plus rien.
 * Les réponses proposées entre crochets sont celles d'alwaysdata.
 */

if ('cli' !== PHP_SAPI) {
    exit(1);
}

chdir(dirname(__DIR__));

function demander(string $question, string $defaut = '', bool $cache = false): string
{
    echo $question.($defaut ? " [$defaut]" : '').' : ';
    // stty -echo : le mot de passe ne s'affiche pas pendant la frappe
    if ($cache) {
        shell_exec('stty -echo 2>/dev/null');
    }
    $reponse = fgets(STDIN);
    if ($cache) {
        shell_exec('stty echo 2>/dev/null');
        echo "\n";
    }
    if (false === $reponse) {
        exit("\nArrêt : aucune réponse.\n");
    }

    return trim($reponse, "\r\n") ?: $defaut;
}

function lancer(string $titre, string $commande): void
{
    echo "\n--- $titre\n";
    passthru($commande, $code);
    if (0 !== $code) {
        echo "\nArrêt : l'étape « $titre » a échoué. Corrige le problème affiché au-dessus, puis relance ce script.\n";
        exit(1);
    }
}

// ---------- 1. Les réglages ----------

if (!file_exists('.env.local')) {
    $compte = basename((string) getenv('HOME'));

    do {
        echo "\nLa base de données (menu Databases > MySQL chez alwaysdata)\n";
        $serveur = demander('Serveur', "mysql-$compte.alwaysdata.net");
        $base = demander('Nom de la base', $compte.'_voisins');
        $utilisateur = demander('Utilisateur', $compte);
        $motDePasse = demander('Mot de passe (il ne s\'affiche pas)', '', true);

        // "serveur:3307" si le port n'est pas celui d'habitude
        [$hote, $port] = explode(':', $serveur.':3306');
        $connexion = null;
        try {
            $connexion = new PDO("mysql:host=$hote;port=$port;dbname=$base;charset=utf8mb4", $utilisateur, $motDePasse, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            echo "\nConnexion refusée : ".$e->getMessage()."\nVérifie les quatre réponses.\n";
        }
    } while (!$connexion);

    // une base neuve : accents et émojis acceptés partout
    if (!$connexion->query('SHOW TABLES')->fetch()) {
        $connexion->exec('ALTER DATABASE `'.str_replace('`', '``', $base).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    // Doctrine veut connaître la version exacte : "8.0.36" ou "10.11.14-MariaDB"
    $version = $connexion->query('SELECT VERSION()')->fetchColumn();
    preg_match('/^\d+\.\d+\.\d+/', $version, $numero);
    $version = $numero[0].(false !== stripos($version, 'mariadb') ? '-MariaDB' : '');

    $adresse = sprintf('mysql://%s:%s@%s/%s?serverVersion=%s&charset=utf8mb4', rawurlencode($utilisateur), rawurlencode($motDePasse), $serveur, rawurlencode($base), $version);

    // umask : le fichier est lisible par ce compte seulement
    $masque = umask(0077);
    file_put_contents('.env.local', implode("\n", [
        'APP_ENV=prod',
        'APP_SECRET='.bin2hex(random_bytes(16)),
        'DEMO_ACTIVE=1',
        // %% : Symfony lirait %40 comme le début d'un réglage
        'DATABASE_URL="'.str_replace('%', '%%', $adresse).'"',
        // l'hébergeur reçoit les visites en https et les transmet au site
        'TRUSTED_PROXIES=REMOTE_ADDR',
        'HEBERGEUR="alwaysdata, 91 rue du Faubourg Saint-Honoré, 75008 Paris, France"',
        '',
    ]));
    umask($masque);
    echo "Réglages enregistrés dans .env.local.\n";
}

// ---------- 2. L'installation ----------

$php = escapeshellarg(PHP_BINARY);
lancer('Bibliothèques', 'composer install --no-dev --optimize-autoloader --no-interaction --no-progress');
lancer('Base de données', "$php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration");
lancer('Membres et annonces d\'exemple', "$php bin/console app:donnees-demo");
lancer('Cache', "$php bin/console cache:clear");

$dossier = getcwd();
echo <<<TEXTE

C'est prêt. Il reste deux réglages dans l'administration de l'hébergeur :

1. Le dossier du site : $dossier/public
2. La tâche de chaque nuit, qui remet la démo à zéro :
   php $dossier/bin/console app:donnees-demo --remise-a-zero --no-interaction

TEXTE;
