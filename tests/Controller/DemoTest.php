<?php

namespace App\Tests\Controller;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\Message;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Le mode démonstration : le bouton, le compte partagé et la remise à zéro.
 */
class DemoTest extends WebTestCase
{
    /** @var KernelBrowser */
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        $em = $this->em();
        $tables = $em->getMetadataFactory()->getAllMetadata();
        $outil = new SchemaTool($em);
        $outil->dropSchema($tables);
        $outil->createSchema($tables);

        $sport = (new Category())->setName('Sport');
        $em->persist($sport);
        foreach (['farid@example.com' => [], 'suzanne@example.com' => [], 'admin@example.com' => ['ROLE_ADMIN'], 'visiteur@test.fr' => [], 'patron@test.fr' => ['ROLE_ADMIN']] as $email => $roles) {
            $membre = (new User())->setFirstname('Prénom')->setLastname('Nom')->setEmail($email)->setPassword('x')->setRoles($roles);
            $annonce = (new Annonce())->setTitle('De '.$email)->setContent('Texte')->setCategory($sport)->setDistrict(5)->setUser($membre)->setContact($email);
            $em->persist($membre);
            $em->persist($annonce);
        }
        $em->flush();
    }

    protected function tearDown(): void
    {
        // la démo reste éteinte pour les autres tests
        unset($_ENV['DEMO_ACTIVE'], $_SERVER['DEMO_ACTIVE']);
        parent::tearDown();
    }

    public function testSansReglageLaDemoNExistePas(): void
    {
        foreach (['/', '/connexion'] as $page) {
            $this->client->request('GET', $page);
            $this->assertSelectorNotExists('form.demo');
            $this->assertSelectorNotExists('.bandeau-demo');
        }
        $this->client->request('POST', '/demo');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testUnClicConnecteAuCompteSansDroitsAdmin(): void
    {
        $this->allumer();
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('.bandeau-demo', 'Site de démonstration');
        $this->client->submitForm('Essayer la démo');
        $this->assertResponseRedirects('/annonce/', 303);
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('form.demo');

        $this->client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testOnRetrouveLAnnonceDemandee(): void
    {
        $this->allumer();
        $id = $this->em()->getRepository(Annonce::class)->findOneBy([])->getId();
        $this->client->request('GET', '/annonce/'.$id);
        $this->client->followRedirect();
        $this->client->submitForm('Essayer la démo');
        $this->assertResponseRedirects('http://localhost/annonce/'.$id, 303);
    }

    public function testSansJetonPersonneNEstConnecte(): void
    {
        $this->allumer();
        $this->client->request('POST', '/demo');
        $this->assertResponseRedirects('/connexion', 303);
        $this->client->request('GET', '/mon-compte');
        $this->assertResponseRedirects('/connexion');
    }

    public function testLeComptePartageGardeSonMotDePasse(): void
    {
        $this->allumer();
        $this->client->loginUser($this->membre('farid@example.com'));
        $crawler = $this->client->request('GET', '/mon-compte');
        $this->assertCount(0, $crawler->filter('a[href="/mon-compte/modifier-le-mot-de-passe"]'));
        $this->assertSelectorTextContains('.menu-profil', 'Me déconnecter');
        $this->assertSelectorTextNotContains('.menu-profil', 'Administration');
        $this->client->request('GET', '/mon-compte/modifier-le-mot-de-passe');
        $this->assertResponseRedirects('/mon-compte');


        // un administrateur a un lien de plus dans le menu du profil
        $this->client->loginUser($this->membre('patron@test.fr'));
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('.menu-profil', 'Administration');

        // les autres membres peuvent toujours le changer
        $this->client->loginUser($this->membre('visiteur@test.fr'));
        $this->client->request('GET', '/mon-compte/modifier-le-mot-de-passe');
        $this->assertResponseIsSuccessful();
    }

    public function testOnPasseDUnProfilALAutre(): void
    {
        $this->allumer();
        $this->client->request('GET', '/');
        $this->client->submitForm('Essayer la démo');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.bandeau-demo', 'tu es Prénom');

        $this->client->submitForm('Passer à Suzanne');
        $this->assertResponseRedirects('/messages', 303);
        $this->client->followRedirect();
        $this->assertSame('suzanne@example.com', $this->connecte());
        // son compte est protégé comme celui de Farid
        $this->client->request('GET', '/mon-compte/modifier-le-mot-de-passe');
        $this->assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();
        $this->client->submitForm('Passer à Farid');
        $this->assertSame('farid@example.com', $this->connecte());
    }

    public function testLeBoutonNOuvreQueLesComptesPartages(): void
    {
        $this->allumer();
        // on bricole le formulaire pour viser un administrateur : c'est Farid qui s'ouvre
        $crawler = $this->client->request('GET', '/');
        $jeton = $crawler->filter('form.demo [name=_token]')->attr('value');
        $this->client->request('POST', '/demo', ['_token' => $jeton, 'profil' => 'admin']);
        $this->assertSame('farid@example.com', $this->connecte());

        // un vrai membre garde son compte
        $this->client->loginUser($this->membre('visiteur@test.fr'));
        $this->client->request('POST', '/demo', ['profil' => 'suzanne']);
        $this->assertSame('visiteur@test.fr', $this->connecte());
    }

    public function testLaRemiseAZeroNeGardeQueLesVraisAdministrateurs(): void
    {
        // démo éteinte : refus, et rien n'est effacé
        $this->assertSame(1, $this->remettreAZero());
        $this->assertCount(5, $this->em()->getRepository(User::class)->findAll());

        $this->allumer();
        $this->assertSame(0, $this->remettreAZero());
        $this->em()->clear();
        $this->assertNotNull($this->membre('patron@test.fr'));
        $this->assertNull($this->membre('visiteur@test.fr'));
        $this->assertNull($this->membre('admin@example.com'));
        // 20 membres fictifs et le vrai administrateur ; 37 annonces fictives et la sienne
        $this->assertCount(21, $this->em()->getRepository(User::class)->findAll());
        $this->assertCount(38, $this->em()->getRepository(Annonce::class)->findAll());

        // le mot de passe écrit dans le code n'ouvre pas le compte
        $hasher = static::getContainer()->get('security.user_password_hasher');
        $this->assertFalse($hasher->isPasswordValid($this->membre('farid@example.com'), 'voisins2023'));

        // la relancer donne le même résultat, sans doublon
        $this->assertSame(0, $this->remettreAZero());
        $this->em()->clear();
        $this->assertCount(38, $this->em()->getRepository(Annonce::class)->findAll());
        $this->assertCount(8, $this->em()->getRepository(Message::class)->findAll());
    }

    public function testLaDemoNEnvoiePasDEmailEtResteHorsDeGoogle(): void
    {
        $this->allumer();
        $crawler = $this->client->request('GET', '/contact');
        $this->assertSelectorExists('meta[name="robots"][content="noindex"]');
        $form = $crawler->filter('.formulaire form')->form();
        $this->client->submit($form, [
            'contact[firstname]' => 'Nina', 'contact[lastname]' => 'Exemple',
            'contact[email]' => 'nina@example.com', 'contact[content]' => 'Bonjour',
        ]);
        $this->assertResponseRedirects('/contact', 303);
        $this->assertEmailCount(0);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-warning', 'pas été envoyé');
    }

    public function testNommerAdmin(): void
    {
        $this->assertSame(0, $this->commande('app:nommer-admin', ['email' => 'visiteur@test.fr']));
        $this->em()->clear();
        $this->assertContains('ROLE_ADMIN', $this->membre('visiteur@test.fr')->getRoles());
        // ni un membre fictif, ni un inconnu
        $this->assertSame(1, $this->commande('app:nommer-admin', ['email' => 'farid@example.com']));
        $this->assertSame(1, $this->commande('app:nommer-admin', ['email' => 'personne@test.fr']));
    }

    private function allumer(): void
    {
        $_ENV['DEMO_ACTIVE'] = $_SERVER['DEMO_ACTIVE'] = '1';
        // le site relit ses réglages au redémarrage
        $this->client->getKernel()->shutdown();
        $this->client->getKernel()->boot();
    }

    private function remettreAZero(): int
    {
        return $this->commande('app:donnees-demo', ['--remise-a-zero' => true]);
    }

    private function commande(string $nom, array $options): int
    {
        $testeur = new CommandTester((new Application($this->client->getKernel()))->find($nom));

        return $testeur->execute($options, ['interactive' => false]);
    }

    // l'e-mail du membre connecté dans le navigateur du test
    private function connecte(): ?string
    {
        $this->client->request('GET', '/');
        $membre = static::getContainer()->get('security.token_storage')->getToken()->getUser();

        return $membre->getUserIdentifier();
    }

    private function membre(string $email): ?User
    {
        return $this->em()->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
