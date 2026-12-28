<?php

namespace App\Tests\Controller;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\Message;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Messagerie, likes et photos.
 */
class MembresTest extends WebTestCase
{
    /** @var KernelBrowser */
    private $client;
    private $dossier;
    private $ids = [];
    private $annonce;

    protected function setUp(): void
    {
        // le navigateur du test est en français (les autres langues : LangueTest)
        $this->client = static::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        $em = $this->em();

        $tables = $em->getMetadataFactory()->getAllMetadata();
        $outil = new SchemaTool($em);
        $outil->dropSchema($tables);
        $outil->createSchema($tables);

        $this->dossier = static::getContainer()->getParameter('dossier_photos');
        (new Filesystem())->remove($this->dossier);

        $membres = [];
        foreach (['auteur', 'voisin', 'curieux'] as $prenom) {
            $membres[$prenom] = (new User())->setFirstname($prenom)->setLastname('Exemple')->setEmail($prenom.'@example.com')->setPassword('x');
            $em->persist($membres[$prenom]);
        }

        $sport = (new Category())->setName('Sport');
        $annonce = (new Annonce())->setTitle('Footing')->setContent('Le dimanche.')->setCategory($sport)
            ->setDistrict(18)->setUser($membres['auteur'])->setContact('auteur@example.com');
        $em->persist($sport);
        $em->persist($annonce);
        $em->flush();

        $this->annonce = $annonce->getId();
        foreach ($membres as $prenom => $membre) {
            $this->ids[$prenom] = $membre->getId();
        }
        $em->clear(); // comme sur le site : chaque page relit la base
    }

    public function testMesFavorisMontreSeulementCeQueJAime(): void
    {
        $page = '/mon-compte/favoris';
        $this->client->request('GET', $page);
        $this->assertResponseRedirects('/connexion');

        $this->connecter('voisin');
        $this->client->request('GET', $page);
        $this->assertSelectorExists('.vide');

        $this->client->request('GET', '/annonce/'.$this->annonce);
        $this->client->submit($this->client->getCrawler()->filter('.form-like')->form());
        $this->client->request('GET', $page);
        $this->assertSelectorTextContains('.carte', 'Footing');
        $this->assertSelectorExists('.like[aria-pressed="true"]');

        // les favoris d'un membre ne sont pas ceux d'un autre
        $this->connecter('curieux');
        $this->client->request('GET', $page);
        $this->assertSelectorNotExists('.carte');

        // un second clic sur le cœur, depuis la page, retire le favori
        $this->connecter('voisin');
        $this->client->request('GET', $page);
        $this->client->submit($this->client->getCrawler()->filter('.form-like')->form());
        $this->client->request('GET', $page);
        $this->assertSelectorNotExists('.carte');
    }

    public function testDeuxMembresSEcriventEtLesAutresNeVoientRien(): void
    {
        $this->client->request('GET', '/messages');
        $this->assertResponseRedirects('/connexion');

        // le voisin écrit depuis l'annonce ; le HTML n'est jamais interprété
        $this->connecter('voisin');
        $this->client->request('GET', '/annonce/'.$this->annonce);
        $this->client->clickLink('Envoyer un message');
        $this->client->submitForm('Envoyer', ['message[content]' => 'Bonjour <script>alert(1)</script>']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.bulle', 'Bonjour <script>alert(1)</script>');
        $this->assertSelectorTextContains('.fil', 'Footing');
        $this->assertSelectorNotExists('.pastille');

        // l'auteur est prévenu, lit, et répond
        $this->connecter('auteur');
        $this->client->request('GET', '/messages');
        $this->assertSelectorTextContains('.entete .pastille', '1');
        $this->client->request('GET', '/messages/'.$this->ids['voisin']);
        $this->assertSelectorNotExists('.entete .pastille');
        $this->client->submitForm('Envoyer', ['message[content]' => 'Avec plaisir']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.envoye', 'Avec plaisir');

        // une seule conversation, avec le dernier message
        $this->client->request('GET', '/messages');
        $this->assertCount(1, $this->client->getCrawler()->filter('.conversations li'));
        $this->assertSelectorTextContains('.conversations', 'Toi : Avec plaisir');

        // un troisième membre ne voit aucun de ces messages
        $this->connecter('curieux');
        $this->client->request('GET', '/messages');
        $this->assertSelectorNotExists('.conversations');
        $this->client->request('GET', '/messages/'.$this->ids['auteur']);
        $this->assertSelectorNotExists('.bulle');
    }

    public function testMessagesRefuses(): void
    {
        $this->connecter('voisin');

        $this->client->request('GET', '/messages/'.$this->ids['auteur']);
        $this->client->submitForm('Envoyer', ['message[content]' => '   ']);
        $this->assertSelectorTextContains('form', 'Écris ton message.');

        // sans jeton CSRF
        $this->client->request('POST', '/messages/'.$this->ids['auteur'], ['message' => ['content' => 'Pub']]);
        $this->assertResponseStatusCodeSame(422);

        // à soi-même, à un membre sans annonce, à un membre inconnu
        foreach ([$this->ids['voisin'], $this->ids['curieux'], 999] as $id) {
            $this->client->request('GET', '/messages/'.$id);
            $this->assertResponseStatusCodeSame(404);
        }
        $this->assertSame(0, $this->em()->getRepository(Message::class)->count([]));
    }

    public function testAimerUneAnnonce(): void
    {
        $this->connecter('voisin');
        $url = '/annonce/'.$this->annonce;

        $this->client->request('GET', $url);
        $this->client->submit($this->client->getCrawler()->filter('.form-like')->form());
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.like[aria-pressed="true"] .total', '1');

        // un second clic retire le like
        $this->client->submit($this->client->getCrawler()->filter('.form-like')->form());
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.like[aria-pressed="false"] .total', '0');

        $this->client->request('POST', $url.'/aimer');
        $this->assertResponseStatusCodeSame(403);

        // pas de bouton sur sa propre annonce
        $this->connecter('auteur');
        $this->client->request('GET', $url);
        $this->assertSelectorNotExists('.form-like');
    }

    public function testPhotoDeProfil(): void
    {
        $this->connecter('voisin');
        $url = '/mon-compte/photo';

        // un faux JPEG et un formulaire vide sont refusés
        $this->client->request('GET', $url);
        $this->client->submitForm('Enregistrer la photo', ['form[photo]' => $this->fichier('piege.jpg', '<?php echo 1;')]);
        $this->assertSelectorTextContains('form', 'Choisis une photo au format JPEG ou PNG.');
        $this->client->submitForm('Enregistrer la photo');
        $this->assertSelectorTextContains('form', 'Choisis une photo.');

        // un vrai début de PNG, mais une image abîmée
        $this->client->submitForm('Enregistrer la photo', ['form[photo]' => $this->fichier('abimee.png', substr($this->png(600, 300), 0, 60))]);
        $this->assertSelectorTextContains('form', 'illisible');
        $this->assertCount(0, $this->photos('profils'));

        $this->client->submitForm('Enregistrer la photo', ['form[photo]' => $this->fichier('moi.png', $this->png(600, 300).'<?php echo 1;')]);
        $this->assertResponseRedirects('/mon-compte');
        $photos = $this->photos('profils');
        $this->assertCount(1, $photos);
        $this->assertSame([400, 400, IMAGETYPE_JPEG], array_slice(getimagesize($photos[0]), 0, 3));
        $this->assertStringNotContainsString('<?php', file_get_contents($photos[0]));

        // une nouvelle photo remplace l'ancienne sur le disque
        $this->client->request('GET', $url);
        $this->client->submitForm('Enregistrer la photo', ['form[photo]' => $this->fichier('moi2.png', $this->png(50, 80))]);
        $this->assertCount(1, $this->photos('profils'));
        $this->assertNotSame($photos, $this->photos('profils'));

        $this->client->request('GET', $url);
        $this->client->submitForm('Supprimer ma photo');
        $this->assertCount(0, $this->photos('profils'));
    }

    public function testPhotoDAnnonce(): void
    {
        $this->connecter('auteur');
        $url = '/annonce/'.$this->annonce.'/edit';

        $this->client->request('GET', $url);
        $this->client->submitForm('Valider', ['annonce[photo]' => $this->fichier('a.png', $this->png(2400, 1200))]);
        $this->client->followRedirect();
        $this->assertSelectorExists('.annonce-photo');
        $this->assertSame([1200, 600], array_slice(getimagesize($this->photos('annonces')[0]), 0, 2));

        // modifier le texte seul garde la photo
        $this->client->request('GET', $url);
        $this->client->submitForm('Valider', ['annonce[title]' => 'Footing du soir']);
        $this->assertCount(1, $this->photos('annonces'));

        $this->client->request('GET', $url);
        $this->client->submitForm('Valider', ['annonce[retirer_photo]' => true]);
        $this->assertCount(0, $this->photos('annonces'));

        // supprimer l'annonce supprime aussi sa photo, ses likes, mais pas les messages
        $this->client->request('GET', $url);
        $this->client->submitForm('Valider', ['annonce[photo]' => $this->fichier('b.png', $this->png(20, 20))]);
        $em = $this->em();
        $annonce = $em->find(Annonce::class, $this->annonce);
        $voisin = $em->find(User::class, $this->ids['voisin']);
        $annonce->addLike($voisin);
        $em->persist((new Message())->setSender($voisin)->setRecipient($annonce->getUser())->setAnnonce($annonce)->setContent('Bonjour'));
        $em->flush();
        $this->client->request('GET', '/annonce/'.$this->annonce);
        $this->client->submitForm('Supprimer');
        $this->assertCount(0, $this->photos('annonces'));
        $this->assertSame(1, $this->em()->getRepository(Message::class)->count([]));
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function connecter(string $prenom): void
    {
        $this->client->loginUser($this->em()->getRepository(User::class)->findOneBy(['email' => $prenom.'@example.com']));
    }

    private function photos(string $dossier): array
    {
        return glob($this->dossier.'/'.$dossier.'/*');
    }

    private function fichier(string $nom, string $contenu): string
    {
        $chemin = sys_get_temp_dir().'/'.$nom;
        file_put_contents($chemin, $contenu);

        return $chemin;
    }

    private function png(int $largeur, int $hauteur): string
    {
        ob_start();
        imagepng(imagecreatetruecolor($largeur, $hauteur));

        return ob_get_clean();
    }
}
