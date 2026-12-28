<?php

namespace App\Controller;

use App\Repository\AnnonceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Les pages "Mon compte" et "Mes favoris". Elles demandent d'être connecté : voir access_control dans security.yaml.
 */
class AccountController extends AbstractController
{
    /**
     * @Route("/mon-compte", name="app_account")
     */
    public function index(): Response
    {
        // le modèle Twig trouve le membre connecté et ses annonces avec app.user
        return $this->render('account/index.html.twig');
    }

    /**
     * Les annonces que le membre connecté aime
     *
     * @Route("/mon-compte/favoris", name="app_account_favoris", methods={"GET"})
     */
    public function favoris(AnnonceRepository $annonceRepository): Response
    {
        return $this->render('account/favoris.html.twig', [
            'annonces' => $annonceRepository->favoris($this->getUser()),
        ]);
    }
}
