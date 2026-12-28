<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Connexion et déconnexion. La vérification du mot de passe se fait dans LoginFormAuthenticator.
 */
class SecurityController extends AbstractController
{
    /**
     * @Route("/connexion", name="app_login")
     */
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
         // déjà connecté : pas besoin de revoir ce formulaire
         if ($this->getUser()) {
             return $this->redirectToRoute('app_account');
         }

        // l'erreur de la dernière tentative, s'il y en a une
        $error = $authenticationUtils->getLastAuthenticationError();
        // l'e-mail déjà tapé, pour ne pas avoir à le ressaisir
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    /**
     * @Route("/deconnexion", name="app_logout")
     */
    // Cette méthode n'est jamais exécutée : Symfony intercepte l'adresse avant
    // (voir "logout" dans config/packages/security.yaml).
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
