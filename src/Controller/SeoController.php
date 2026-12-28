<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Les deux fichiers lus par les moteurs de recherche.
 * Ils sont créés par Symfony pour contenir toujours le bon nom de domaine.
 */
class SeoController extends AbstractController
{
    /**
     * Les pages publiques, que Google peut afficher dans ses résultats.
     * Les autres (compte, annonces des membres...) sont en "noindex" dans base.html.twig.
     */
    public const PAGES_PUBLIQUES = ['app_home', 'app_concept', 'app_register', 'app_contact', 'app_legal'];

    /**
     * Le plan du site : la liste des pages à lire
     *
     * @Route("/sitemap.xml", name="app_sitemap", methods={"GET"})
     */
    public function sitemap(): Response
    {
        // le type "application/xml" indique que ce n'est pas une page HTML
        $response = new Response('', Response::HTTP_OK, ['Content-Type' => 'application/xml']);

        return $this->render('seo/sitemap.xml.twig', ['pages' => self::PAGES_PUBLIQUES], $response);
    }

    /**
     * Les consignes données aux robots des moteurs de recherche
     *
     * @Route("/robots.txt", name="app_robots", methods={"GET"})
     */
    public function robots(): Response
    {
        $response = new Response('', Response::HTTP_OK, ['Content-Type' => 'text/plain']);

        return $this->render('seo/robots.txt.twig', [], $response);
    }
}
