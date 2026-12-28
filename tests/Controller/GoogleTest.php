<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\GoogleConnexion;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * "Continuer avec Google". Les réponses de Google sont imitées : les tests n'utilisent pas internet.
 */
class GoogleTest extends WebTestCase
{
    /** @var KernelBrowser */
    private $client;
    private $envoye;
    private $jeton;

    protected function setUp(): void
    {
        // le navigateur du test est en français (les autres langues : LangueTest)
        $this->client = static::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        $em = $this->em();
        $tables = $em->getMetadataFactory()->getAllMetadata();
        $outil = new SchemaTool($em);
        $outil->dropSchema($tables);
        $outil->createSchema($tables);

        $membre = (new User())->setFirstname('Nina')->setLastname('Exemple')->setEmail('nina@example.com');
        $membre->setPassword(static::getContainer()->get('security.user_password_hasher')->hashPassword($membre, 'motdepasse'));
        $em->persist($membre);
        $em->flush();
    }

    public function testSansIdentifiantsLeBoutonEstCache(): void
    {
        $this->client->request('GET', '/connexion');
        $this->assertSelectorNotExists('.btn-google');
        $this->client->request('GET', '/connexion/google');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testInscriptionPuisConnexion(): void
    {
        $this->activer();
        $this->client->request('GET', '/inscription');
        $this->assertSelectorTextContains('.btn-google', 'Continuer avec Google');

        // la page demandée avant la connexion est retrouvée après
        $this->client->request('GET', '/annonce/');
        $this->allerRetour(['sub' => '111', 'email' => 'leo@example.com', 'given_name' => 'Léo', 'family_name' => 'Martin']);
        $this->assertResponseRedirects('http://localhost/annonce/');

        $leo = $this->membre('leo@example.com');
        $this->assertSame(['111', 'Léo', 'Martin', null], [$leo->getGoogleId(), $leo->getFirstname(), $leo->getLastname(), $leo->getPassword()]);
        $this->assertSame([], array_diff($leo->getRoles(), ['ROLE_USER']));

        // ce qui a été envoyé à Google
        $this->assertSame('le-code', $this->envoye['code']);
        $this->assertSame('http://localhost/connexion/google/retour', $this->envoye['redirect_uri']);

        // plus tard, même avec un nouvel e-mail chez Google : le même compte
        $this->client->request('GET', '/deconnexion');
        $this->allerRetour(['sub' => '111', 'email' => 'autre@example.com']);
        $this->client->request('GET', '/mon-compte');
        $this->assertSelectorTextContains('h1', 'Bonjour Léo');
        $this->assertSelectorNotExists('.btn-google');
        $this->assertSame(2, $this->em()->getRepository(User::class)->count([]));

        // sans mot de passe, il peut en choisir un, puis se connecter avec
        $this->client->request('GET', '/mon-compte/modifier-le-mot-de-passe');
        $this->client->submitForm('Enregistrer', ['change_password[new_password][first]' => 'nouveau-secret', 'change_password[new_password][second]' => 'nouveau-secret']);
        $this->assertResponseRedirects('/mon-compte');
        $this->client->request('GET', '/deconnexion');
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['email' => 'leo@example.com', 'password' => 'nouveau-secret']);
        $this->assertResponseRedirects('/mon-compte');
    }

    public function testUnMembreSansMotDePasseNePeutPasEtreDevine(): void
    {
        $this->activer();
        $this->allerRetour(['sub' => '111', 'email' => 'leo@example.com']);
        $this->client->request('GET', '/deconnexion');
        foreach (['', 'motdepasse'] as $essai) {
            $this->client->request('GET', '/connexion');
            $this->client->submitForm('Se connecter', ['email' => 'leo@example.com', 'password' => $essai]);
            $this->assertResponseRedirects('/connexion');
        }
    }

    public function testUnCompteExistantDoitEtreRelieParSonProprietaire(): void
    {
        $this->activer();

        // même e-mail : pas de connexion automatique
        $this->allerRetour(['sub' => '222', 'email' => 'nina@example.com']);
        $this->assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert', 'Un compte existe déjà');
        $this->assertNull($this->membre('nina@example.com')->getGoogleId());

        // connectée avec son mot de passe, elle relie son compte
        $this->client->submitForm('Se connecter', ['email' => 'nina@example.com', 'password' => 'motdepasse']);
        $this->client->request('GET', '/mon-compte');
        $this->assertSelectorTextContains('.btn-google', 'Relier mon compte Google');
        $this->allerRetour(['sub' => '222', 'email' => 'nina@example.com']);
        $this->assertResponseRedirects('/mon-compte');
        $this->assertSame('222', $this->membre('nina@example.com')->getGoogleId());

        // un compte Google ne sert qu'à un seul membre
        $this->client->request('GET', '/deconnexion');
        $this->allerRetour(['sub' => '333', 'email' => 'leo@example.com']);
        $this->allerRetour(['sub' => '222', 'email' => 'nina@example.com']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'déjà relié à un autre membre');
        $this->assertSame('333', $this->membre('leo@example.com')->getGoogleId());
    }

    /**
     * @dataProvider reponsesRefusees
     */
    public function testReponsesRefusees(array $profil, array $retour = []): void
    {
        $this->activer();
        $this->allerRetour($profil + ['sub' => '444', 'email' => 'pirate@example.com'], $retour);
        $this->assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'La connexion avec Google n\'a pas abouti');
        $this->assertNull($this->membre('pirate@example.com'));
    }

    public function reponsesRefusees(): array
    {
        return [
            'profil créé pour un autre site' => [['aud' => 'autre-site']],
            'profil créé par un autre que Google' => [['iss' => 'https://pirate.example']],
            'profil expiré' => [['exp' => 1]],
            'profil d\'une autre demande' => [['nonce' => 'faux']],
            'e-mail non vérifié' => [['email_verified' => false]],
            'faux state' => [[], ['state' => 'faux']],
            'visiteur qui annule' => [[], ['code' => null, 'error' => 'access_denied']],
            'code refusé par Google' => [[], ['code' => 'refuse']],
        ];
    }

    public function testUneReponseNeSertQuUneFois(): void
    {
        $this->activer();
        $adresse = $this->allerRetour(['sub' => '111', 'email' => 'leo@example.com']);
        $this->client->request('GET', '/deconnexion');
        $this->client->request('GET', $adresse);
        $this->assertResponseRedirects('/connexion');
    }

    /** Remplace Google par une imitation */
    private function activer(): void
    {
        $this->client->disableReboot();
        $google = new MockHttpClient(function (string $methode, string $adresse, array $options): MockResponse {
            parse_str($options['body'], $this->envoye);
            if ('refuse' === $this->envoye['code']) {
                return new MockResponse('{"error":"invalid_grant"}', ['http_code' => 400]);
            }

            return new MockResponse(json_encode(['id_token' => $this->jeton]));
        });
        static::getContainer()->set(GoogleConnexion::class, new GoogleConnexion($google, 'mon-id', 'mon-secret'));
    }

    /** Clique sur le bouton, puis revient de Google avec ce profil */
    private function allerRetour(array $profil, array $retour = []): string
    {
        $this->client->request('GET', '/connexion/google');
        $adresse = $this->client->getResponse()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $adresse);
        $this->assertStringNotContainsString('mon-secret', $adresse);
        parse_str(parse_url($adresse, PHP_URL_QUERY), $demande);

        $profil += ['iss' => 'https://accounts.google.com', 'aud' => 'mon-id', 'exp' => time() + 60, 'nonce' => $demande['nonce'], 'email_verified' => true];
        $this->jeton = 'x.'.rtrim(strtr(base64_encode(json_encode($profil)), '+/', '-_'), '=').'.x';

        $url = '/connexion/google/retour?'.http_build_query($retour + ['code' => 'le-code', 'state' => $demande['state']]);
        $this->client->request('GET', $url);

        // PKCE : la preuve envoyée correspond à celle annoncée au départ
        if (isset($this->envoye['code_verifier']) && !$retour) {
            $this->assertSame($demande['code_challenge'], rtrim(strtr(base64_encode(hash('sha256', $this->envoye['code_verifier'], true)), '+/', '-_'), '='));
        }

        return $url;
    }

    private function membre(string $email): ?User
    {
        $this->em()->clear();

        return $this->em()->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
