<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * La page "Mon compte". Elle demande d'être connecté : voir access_control dans security.yaml.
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
}
