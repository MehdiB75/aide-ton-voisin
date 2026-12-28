<?php

namespace App\Tests\Controller;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Vérifie les règles importantes du site. Pour lancer les tests :
 * php bin/console doctrine:database:create --env=test   (une seule fois)
 * php bin/phpunit
 */
class AnnonceControllerTest extends WebTestCase
{
    /** @var KernelBrowser */
    private $client;
    /** @var EntityManagerInterface */
    private $em;
    private $annonce;

    protected function setUp(): void
    {
        // le navigateur du test est en français (les autres langues : LangueTest)
        $this->client = static::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // base de test vidée avant chaque test
        $tables = $this->em->getMetadataFactory()->getAllMetadata();
        $outil = new SchemaTool($this->em);
        $outil->dropSchema($tables);
        $outil->createSchema($tables);

        $sport = (new Category())->setName('Sport');
        $plomberie = (new Category())->setName('Plomberie');
        $auteur = $this->membre('auteur');
        $this->membre('voisin');
        $this->membre('admin', ['ROLE_ADMIN']);

        $this->annonce = $this->annonce('Footing du dimanche', $sport, 18, $auteur);
        $this->annonce('Réparer une fuite', $plomberie, 13, $auteur);

        $this->em->persist($sport);
        $this->em->persist($plomberie);
        $this->em->flush();
    }

    public function testUnVisiteurDoitSeConnecter(): void
    {
        $this->client->request('GET', '/annonce/');
        $this->assertResponseRedirects('/connexion');
    }

    public function testUnMembreNePeutPasToucherAUneAnnonceDUnAutre(): void
    {
        $this->connecter('voisin');
        $url = '/annonce/'.$this->annonce->getId();

        $this->client->request('GET', $url);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('form[action="'.$url.'"]');

        $this->client->request('GET', $url.'/edit');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', $url.'/edit', ['annonce' => ['title' => 'Piraté']]);
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', $url);
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(2, $this->nombreAnnonces());
    }

    public function testLAuteurModifiePuisSupprimeSonAnnonce(): void
    {
        $this->connecter('auteur');
        $url = '/annonce/'.$this->annonce->getId();

        $this->client->request('GET', $url.'/edit');
        $this->client->submitForm('Valider', ['annonce[title]' => 'Footing du samedi']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'Footing du samedi');

        $this->client->submitForm('Supprimer');
        $this->assertResponseRedirects('/mon-compte');
        $this->assertSame(1, $this->nombreAnnonces());
    }

    public function testUnAdministrateurPeutModifierUneAnnonce(): void
    {
        $this->connecter('admin');
        $this->client->request('GET', '/annonce/'.$this->annonce->getId().'/edit');
        $this->assertResponseIsSuccessful();
    }

    public function testPublierUneAnnonce(): void
    {
        $this->connecter('voisin');
        $this->client->request('GET', '/annonce/new');

        // formulaire vide : des messages d'erreur, pas de plantage
        $this->client->submitForm('Valider');
        $this->assertSelectorTextContains('form', 'Donne un titre à ton annonce.');
        $this->assertSelectorTextContains('form', 'Choisis un arrondissement.');

        $this->client->submitForm('Valider', [
            'annonce[title]' => 'Prêt de perceuse',
            'annonce[content]' => 'Pour le week-end.',
            'annonce[category]' => '1',
            'annonce[district]' => '1',
        ]);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'Prêt de perceuse');
        // l'e-mail de l'auteur n'est jamais affiché
        $this->assertStringNotContainsString('voisin@example.com', $this->client->getResponse()->getContent());
        $this->assertSelectorTextContains('.plaque', 'Paris 1er');
    }

    public function testRechercheParArrondissementEtCategorie(): void
    {
        $this->connecter('voisin');

        $this->client->request('GET', '/annonce/?arrondissement=18');
        $this->assertSelectorTextSame('.carte h2', 'Footing du dimanche');
        $this->assertSelectorTextContains('.resultat', '1 annonce');

        $this->client->request('GET', '/annonce/');
        $this->client->clickLink('Plomberie');
        $this->assertSelectorTextSame('.carte h2', 'Réparer une fuite');

        // chercher un arrondissement garde la catégorie choisie
        $this->client->submitForm('Chercher', ['arrondissement' => '18'], 'GET');
        $this->assertSelectorTextContains('.resultat', 'Aucune annonce');

        $this->client->request('GET', '/annonce/?arrondissement=18&categorie=999');
        $this->assertResponseIsSuccessful();

        $this->client->request('GET', '/annonce/?arrondissement=7');
        $this->assertSelectorTextContains('.resultat', 'Aucune annonce');
    }

    public function testRechercheParMots(): void
    {
        $this->connecter('voisin');

        // sans accent, au pluriel, avec un petit mot, ou par le nom de la catégorie
        foreach (['reparer', 'une fuite', 'FUITES', 'plomberie', 'fuite plomberie'] as $texte) {
            $this->client->request('GET', '/annonce/', ['q' => $texte]);
            $this->assertCount(1, $this->client->getCrawler()->filter('.carte'), $texte);
            $this->assertSelectorTextSame('.carte h2', 'Réparer une fuite');
        }

        // la carte de Paris compte les mêmes annonces que la liste
        $this->assertSelectorExists('.plan a.plan-1[href*="arrondissement=13"]');
        $this->assertSelectorExists('.plan a.plan-0[href*="arrondissement=18"]');

        // le texte cherché est affiché tel quel, jamais interprété comme du HTML
        $this->client->request('GET', '/annonce/', ['q' => '<b>perceuse</b> %']);
        $this->assertSelectorTextContains('.resultat', 'Aucune annonce');
        $this->assertSelectorTextContains('.resultat', '<b>perceuse</b> %');

        // adresse bricolée ou recherche vide : toutes les annonces, pas de plantage
        foreach ([['q' => ['x']], ['q' => ' '], ['q' => '%']] as $parametres) {
            $this->client->request('GET', '/annonce/', $parametres);
            $this->assertResponseIsSuccessful();
            $this->assertCount(2, $this->client->getCrawler()->filter('.carte'));
        }
    }

    public function testLAccueilMontreLesDernieresAnnoncesSansLesContacts(): void
    {
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('.carte h3', 'Réparer une fuite');
        $this->assertCount(2, $this->client->getCrawler()->filter('.carte'));
        // ni e-mail, ni description, ni bouton réservé aux membres
        $this->assertStringNotContainsString('auteur@example.com', $this->client->getResponse()->getContent());
        $this->assertStringNotContainsString('Description de test.', $this->client->getResponse()->getContent());
        $this->assertSelectorNotExists('.ecrire, .form-like');

        // jamais plus de quatre
        $auteur = $this->em->getRepository(User::class)->findOneBy(['email' => 'auteur@example.com']);
        $sport = $this->em->getRepository(Category::class)->findOneBy(['name' => 'Sport']);
        foreach (['Natation', 'Vélo', 'Tennis'] as $titre) {
            $this->annonce($titre, $sport, 11, $auteur);
        }
        $this->em->flush();
        $this->client->request('GET', '/');
        $this->assertCount(4, $this->client->getCrawler()->filter('.carte'));
        $this->assertSelectorTextContains('.titre-lien', 'Voir les 5 annonces');

        // cliquer sur une annonce demande de se connecter
        $this->client->clickLink('Tennis');
        $this->assertResponseRedirects('/connexion');
    }

    public function testInscription(): void
    {
        $champs = [
            'register[firstname]' => 'Nina',
            'register[lastname]' => 'Exemple',
            'register[email]' => 'nina@example.com',
            'register[password][first]' => 'motdepasse',
            'register[password][second]' => 'motdepasse',
        ];

        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', ['register[email]' => 'voisin@example.com'] + $champs);
        $this->assertSelectorTextContains('form', 'Un compte existe déjà avec cet e-mail.');

        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', $champs);
        $this->client->followRedirect();
        $this->client->submitForm('Se connecter', ['email' => 'nina@example.com', 'password' => 'motdepasse']);
        $this->assertResponseRedirects('/mon-compte');
    }

    public function testChangerDeMotDePasse(): void
    {
        $this->connecter('voisin');
        $champs = ['change_password[new_password][first]' => 'nouveau-secret', 'change_password[new_password][second]' => 'nouveau-secret'];

        $this->client->request('GET', '/mon-compte/modifier-le-mot-de-passe');
        $this->client->submitForm('Modifier', ['change_password[old_password]' => 'faux'] + $champs);
        $this->assertSelectorTextContains('form', 'Ton mot de passe actuel est incorrect.');

        $this->client->submitForm('Modifier', ['change_password[old_password]' => 'motdepasse'] + $champs);
        $this->assertResponseRedirects('/mon-compte');
    }

    public function testLeFormulaireDeContactEnvoieUnEmail(): void
    {
        $this->client->request('GET', '/contact');
        $this->client->submitForm('Envoyer', [
            'contact[firstname]' => 'Nina',
            'contact[lastname]' => 'Exemple',
            'contact[email]' => 'nina@example.com',
            'contact[content]' => 'Bonjour !',
        ]);
        $this->assertResponseRedirects('/contact');
        $this->assertEmailCount(1);
    }

    public function testLAdministrationEstReserveeAuxAdministrateurs(): void
    {
        $this->connecter('voisin');
        $this->client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);

        $this->connecter('admin');
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
    }

    private function membre(string $prenom, array $roles = []): User
    {
        $membre = (new User())
            ->setFirstname($prenom)
            ->setLastname('Exemple')
            ->setEmail($prenom.'@example.com')
            ->setRoles($roles);
        $membre->setPassword(static::getContainer()->get('security.user_password_hasher')->hashPassword($membre, 'motdepasse'));
        $this->em->persist($membre);

        return $membre;
    }

    private function annonce(string $titre, Category $categorie, int $arrondissement, User $auteur): Annonce
    {
        $annonce = (new Annonce())
            ->setTitle($titre)
            ->setContent('Description de test.')
            ->setCategory($categorie)
            ->setDistrict($arrondissement)
            ->setUser($auteur)
            ->setContact($auteur->getEmail());
        $this->em->persist($annonce);

        return $annonce;
    }

    private function connecter(string $prenom): void
    {
        $repository = static::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class);
        $this->client->loginUser($repository->findOneBy(['email' => $prenom.'@example.com']));
    }

    private function nombreAnnonces(): int
    {
        return static::getContainer()->get(EntityManagerInterface::class)->getRepository(Annonce::class)->count([]);
    }
}
