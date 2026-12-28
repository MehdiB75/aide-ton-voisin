<?php

namespace App\Tests\Controller;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\User;
use App\EventListener\LangueListener;
use App\Service\Arrondissement;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Les quatre langues du site.
 */
class LangueTest extends WebTestCase
{
    /** @var KernelBrowser */
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient([], ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $tables = $em->getMetadataFactory()->getAllMetadata();
        $outil = new SchemaTool($em);
        $outil->dropSchema($tables);
        $outil->createSchema($tables);

        $membre = (new User())->setFirstname('Nina')->setLastname('Exemple')->setEmail('nina@example.com')->setPassword('x');
        $materiel = (new Category())->setName('Prêt de matériel');
        $em->persist($membre);
        $em->persist($materiel);
        // la première est une annonce d'exemple, traduite ; la seconde est écrite par un membre
        foreach (['Prêt d\'une machine à coudre', 'Ma vieille tondeuse'] as $titre) {
            $em->persist((new Annonce())->setTitle($titre)->setContent('Texte')->setCategory($materiel)
                ->setDistrict(1)->setUser($membre)->setContact('nina@example.com'));
        }
        $em->flush();
    }

    /**
     * @dataProvider navigateurs
     */
    public function testLaLangueDuNavigateurEstReconnue(string $navigateur, string $langue): void
    {
        $this->client->request('GET', '/', [], [], ['HTTP_ACCEPT_LANGUAGE' => $navigateur]);
        $this->assertSelectorExists('html[lang="'.$langue.'"]');
    }

    public function navigateurs(): array
    {
        return [
            'Espagne' => ['es-ES,es;q=0.9,en;q=0.8', 'es'],
            'Catalogne' => ['ca,es;q=0.9', 'ca'],
            'États-Unis' => ['en-US', 'en'],
            'France' => ['fr-FR,fr;q=0.9,en;q=0.8', 'fr'],
            'Allemagne : pas dans la liste, donc anglais' => ['de-DE', 'en'],
            'rien' => ['', 'en'],
        ];
    }

    public function testLaLangueChoisieEstGardee(): void
    {
        $this->client->request('GET', '/concept?source=test');
        $this->client->clickLink('Español');
        $this->assertSame('/concept?source=test&lang=es', $this->client->getRequest()->getRequestUri());
        $this->assertSelectorTextContains('h1', 'Cómo funciona');

        // sans ?lang dans l'adresse : le cookie suffit
        $this->client->request('GET', '/contact');
        $this->assertSelectorTextContains('h1', 'Contacta con nosotros');

        // une langue inconnue est ignorée, sans plantage
        foreach (['?lang=xx', '?lang[]=es', '?lang='] as $parametre) {
            $this->client->request('GET', '/contact'.$parametre);
            $this->assertResponseIsSuccessful();
            $this->assertSelectorExists('html[lang="es"]');
        }
    }

    public function testLesErreursDesFormulairesSontTraduites(): void
    {
        $this->client->request('GET', '/inscription?lang=ca');
        $this->client->submitForm('Crea el meu compte', ['register[email]' => 'nina@example.com', 'register[firstname]' => 'Laia', 'register[lastname]' => 'Exemple']);
        $this->assertSelectorTextContains('form', 'Ja existeix un compte amb aquest correu electrònic.');
        $this->assertSelectorTextContains('form', 'Tria una contrasenya.');
    }

    public function testLesPagesDErreurSontTraduites(): void
    {
        // debug=false : la page que voit un visiteur, et non celle du développeur
        static::ensureKernelShutdown();
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/page-inconnue?lang=es');
        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('h1', 'Esta página no existe');
    }

    public function testLesAnnoncesDExempleSontTraduitesEtTrouvees(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->client->loginUser($em->getRepository(User::class)->findOneBy([]));

        $this->client->request('GET', '/annonce/?lang=es');
        $titres = $this->client->getCrawler()->filter('.carte h2')->extract(['_text']);
        $this->assertSame(['Ma vieille tondeuse', 'Presto una máquina de coser'], $titres);
        $this->assertSelectorTextContains('.plaque', 'París 1.º');

        // chercher en espagnol, avec ou sans accent, ou avec le mot français
        foreach (['maquina', 'máquinas de coser', 'coudre'] as $texte) {
            $this->client->request('GET', '/annonce/', ['q' => $texte]);
            $this->assertCount(1, $this->client->getCrawler()->filter('.carte'), $texte);
        }
        // le nom de la catégorie, traduit lui aussi, trouve les deux
        $this->client->request('GET', '/annonce/', ['q' => 'préstamo']);
        $this->assertCount(2, $this->client->getCrawler()->filter('.carte'));

        // le texte cherché n'est jamais interprété comme du HTML, même dans une phrase traduite
        $this->client->request('GET', '/annonce/', ['q' => '<b>x</b>']);
        $this->assertSelectorTextContains('.resultat', '<b>x</b>');
        $this->assertSelectorNotExists('.resultat b');
    }

    public function testChaqueTexteExisteDansLesTroisLangues(): void
    {
        $dossier = static::getContainer()->getParameter('kernel.project_dir').'/translations/';

        foreach (['messages', 'validators', 'contenu'] as $domaine) {
            $anglais = Yaml::parseFile($dossier.$domaine.'.en.yaml');
            foreach (['en', 'es', 'ca'] as $langue) {
                $textes = Yaml::parseFile($dossier.$domaine.'.'.$langue.'.yaml');
                $this->assertSame(array_keys($anglais), array_keys($textes), $domaine.' '.$langue);
                foreach ($textes as $francais => $traduction) {
                    $this->assertNotSame('', trim($traduction), $francais);
                    // les mots remplacés (%count%, {{ limit }}) et les liens sont tous là
                    $this->assertSame($this->reperes($francais), $this->reperes($traduction), $langue.' : '.$francais);
                }
            }
        }
    }

    public function testLesArrondissements(): void
    {
        $translator = static::getContainer()->get('translator');
        $arrondissement = new Arrondissement($translator);
        $attendus = [
            'en' => ['Paris 1st', 'Paris 2nd', 'Paris 3rd', 'Paris 4th', 'Paris 11th', 'Paris 12th', 'Paris 20th'],
            'es' => ['París 1.º', 'París 2.º', 'París 3.º', 'París 4.º', 'París 11.º', 'París 12.º', 'París 20.º'],
            'ca' => ['París 1r', 'París 2n', 'París 3r', 'París 4t', 'París 11è', 'París 12è', 'París 20è'],
            'fr' => ['Paris 1er', 'Paris 2e', 'Paris 3e', 'Paris 4e', 'Paris 11e', 'Paris 12e', 'Paris 20e'],
        ];
        $this->assertSame(array_keys(LangueListener::LANGUES), array_keys($attendus));
        foreach ($attendus as $langue => $noms) {
            $translator->setLocale($langue);
            $this->assertSame($noms, array_map([$arrondissement, 'nom'], [1, 2, 3, 4, 11, 12, 20]));
        }
    }

    /** Les parties d'un texte que la traduction doit garder telles quelles */
    private function reperes(string $texte): array
    {
        preg_match_all('/%[a-z]+%|\{\{ [a-z]+ \}\}|href="[^"]*"/', $texte, $trouves);
        // le singulier et le pluriel répètent %count% : une seule fois suffit
        $reperes = array_values(array_unique($trouves[0]));
        sort($reperes);

        return $reperes;
    }
}
