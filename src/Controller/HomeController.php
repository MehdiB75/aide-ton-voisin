<?php

namespace App\Controller;

use App\Repository\AnnonceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Les pages simples du site : accueil, concept et mentions légales.
 * Un contrôleur reçoit la demande du navigateur et renvoie une page (Response).
 */
class HomeController extends AbstractController
{
    /**
     * Accueil. Symfony fournit tout seul le AnnonceRepository demandé en paramètre :
     * c'est l'injection de dépendances.
     *
     * @Route("/", name="app_home")
     */
    public function index(AnnonceRepository $annonceRepository): Response
    {
        // nombre d'annonces par arrondissement, pour colorer la carte de Paris
        $totaux = $annonceRepository->countByDistrict();

        return $this->render('home/index.html.twig', [
            // les 4 dernières annonces, visibles sans être inscrit (mais sans e-mail ni description)
            'annonces' => $annonceRepository->dernieres(4),
            'totaux' => $totaux,
            // la somme des 20 arrondissements = le nombre total d'annonces
            'total' => array_sum($totaux),
        ]);
    }

    /**
     * @Route("/concept", name="app_concept")
     */
    public function concept(): Response
    {
        return $this->render('concept.html.twig');
    }

    /**
     * @Route("/mentions-legales", name="app_legal")
     */
    public function legal(): Response
    {
        return $this->render('legal.html.twig');
    }
}
