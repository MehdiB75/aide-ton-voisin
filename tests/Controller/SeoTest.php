<?php

namespace App\Tests\Controller;

use App\Controller\SeoController;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SeoTest extends WebTestCase
{
    public function testChaquePagePubliqueAUnTitreEtUneDescriptionUniques(): void
    {
        $client = static::createClient();
        $router = static::getContainer()->get('router');
        $titres = $descriptions = [];

        foreach (SeoController::PAGES_PUBLIQUES as $page) {
            $adresse = $router->generate($page);
            // un paramètre en plus ne doit pas changer l'adresse officielle
            $crawler = $client->request('GET', $adresse.'?source=test');

            $this->assertResponseIsSuccessful();
            $this->assertCount(1, $crawler->filter('h1'));
            $this->assertSelectorNotExists('meta[name="robots"]');
            $this->assertSame('http://localhost'.$adresse, $crawler->filter('link[rel="canonical"]')->attr('href'));

            $titres[] = $crawler->filter('title')->text();
            $descriptions[] = $crawler->filter('meta[name="description"]')->attr('content');
        }

        $this->assertSame($titres, array_unique($titres));
        $this->assertSame($descriptions, array_unique($descriptions));
    }

    public function testChaqueLangueASonAdressePourLesMoteursDeRecherche(): void
    {
        $crawler = static::createClient()->request('GET', '/concept?lang=ca&source=test');
        $this->assertSame('http://localhost/concept?lang=ca', $crawler->filter('link[rel="canonical"]')->attr('href'));
        $this->assertSame(['en', 'es', 'ca', 'fr', 'x-default'], $crawler->filter('link[rel="alternate"]')->extract(['hreflang']));
        $this->assertFileExists(static::getContainer()->getParameter('kernel.project_dir').'/public'.parse_url($crawler->filter('meta[property="og:image"]')->attr('content'), PHP_URL_PATH));
    }

    public function testLaPageDeConnexionNEstPasIndexee(): void
    {
        static::createClient()->request('GET', '/connexion');
        $this->assertSelectorExists('meta[name="robots"][content="noindex"]');
    }

    public function testSitemapEtRobots(): void
    {
        $client = static::createClient();

        $client->request('GET', '/sitemap.xml');
        $this->assertResponseIsSuccessful();
        $xml = simplexml_load_string($client->getResponse()->getContent());
        $this->assertCount(count(SeoController::PAGES_PUBLIQUES), $xml->url);
        $this->assertSame('http://localhost/', (string) $xml->url[0]->loc);

        $client->request('GET', '/robots.txt');
        $this->assertStringContainsString('Sitemap: http://localhost/sitemap.xml', $client->getResponse()->getContent());
    }

    public function testLesFichiersDeLApplicationExistent(): void
    {
        $crawler = static::createClient()->request('GET', '/');
        $public = static::getContainer()->getParameter('kernel.project_dir').'/public';

        // la fiche de l'application est liée à la page, et chaque icône a la taille annoncée
        $fiche = json_decode(file_get_contents($public.$crawler->filter('link[rel="manifest"]')->attr('href')), true);
        $this->assertSame('standalone', $fiche['display']);
        foreach ($fiche['icons'] as $icone) {
            [$largeur, $hauteur] = getimagesize($public.$icone['src']);
            $this->assertSame($icone['sizes'], $largeur.'x'.$hauteur);
        }

        $this->assertFileExists($public.$crawler->filter('link[rel="apple-touch-icon"]')->attr('href'));
        $this->assertFileExists($public.'/sw.js');
        $this->assertFileExists($public.'/hors-ligne.html');
    }
}
