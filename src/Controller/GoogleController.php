<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\LoginFormAuthenticator;
use App\Service\Demo;
use App\Service\GoogleConnexion;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;

/**
 * "Continuer avec Google" : inscription, connexion, et compte existant à relier.
 * Les échanges avec Google sont dans src/Service/GoogleConnexion.php.
 */
class GoogleController extends AbstractController
{
    private $google;
    private $demo;

    public function __construct(GoogleConnexion $google, Demo $demo)
    {
        $this->google = $google;
        $this->demo = $demo;
    }

    /**
     * Le bouton mène ici : on envoie le visiteur chez Google.
     *
     * @Route("/connexion/google", name="app_google", methods={"GET"})
     */
    public function depart(Request $request): Response
    {
        if (!$this->google->estActive()) {
            throw $this->createNotFoundException('GOOGLE_CLIENT_ID et GOOGLE_CLIENT_SECRET manquent dans .env.local.');
        }

        return $this->redirect($this->google->adresse($request->getSession(), $this->adresseRetour()));
    }

    /**
     * Google renvoie le visiteur ici. Cette adresse doit être déclarée chez Google, à la lettre près.
     *
     * @Route("/connexion/google/retour", name="app_google_retour", methods={"GET"})
     */
    public function retour(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager, UserAuthenticatorInterface $userAuthenticator, LoginFormAuthenticator $authenticator, LoggerInterface $logger): Response
    {
        if (!$this->google->estActive()) {
            throw $this->createNotFoundException();
        }

        // déjà connecté : il relie son compte depuis "Mon compte". Sinon, il se connecte.
        $membre = $this->getUser();
        $pageErreur = $membre ? 'app_account' : 'app_login';

        try {
            $profil = $this->google->profil(
                $request->getSession(),
                (string) $request->query->get('code'),
                (string) $request->query->get('state'),
                $this->adresseRetour()
            );
        } catch (\RuntimeException $e) {
            // la vraie raison est dans var/log/dev.log, le visiteur voit un message simple
            $logger->error('Connexion Google : '.$e->getMessage());
            $this->addFlash('danger', 'La connexion avec Google n\'a pas abouti. Réessaie, ou utilise ton e-mail et ton mot de passe.');

            return $this->redirectToRoute($pageErreur);
        }

        // le compte de la démo sert à tout le monde : personne ne peut le relier au sien
        if ($this->demo->estComptePartage($membre)) {
            $this->addFlash('warning', 'Ce compte est partagé : il ne peut pas être relié à Google.');

            return $this->redirectToRoute('app_account');
        }

        // un membre a-t-il déjà utilisé ce compte Google ?
        $relie = $userRepository->findOneBy(['googleId' => $profil['sub']]);

        if ($membre instanceof User) {
            return $this->relier($membre, $relie, $profil['sub'], $entityManager);
        }

        if (!$relie) {
            if ($userRepository->findOneBy(['email' => $profil['email']])) {
                // On ne relie pas tout seul : le site ne vérifie pas les e-mails à l'inscription,
                // quelqu'un d'autre a donc pu créer ce compte avec cette adresse.
                $this->addFlash('warning', 'Un compte existe déjà avec cet e-mail. Connecte-toi avec ton mot de passe, puis choisis « Relier mon compte Google » dans Mon compte.');

                return $this->redirectToRoute('app_login');
            }

            // première visite : on crée le compte, sans mot de passe
            $relie = (new User())
                ->setGoogleId($profil['sub'])
                ->setEmail($profil['email'])
                // certains comptes Google n'ont pas de prénom : on prend le début de l'e-mail
                ->setFirstname(mb_substr($profil['given_name'] ?? strstr($profil['email'], '@', true), 0, 40))
                ->setLastname(mb_substr($profil['family_name'] ?? '', 0, 40));
            $entityManager->persist($relie);
            $entityManager->flush();

            $this->addFlash('success', 'Bienvenue ! Ton compte est créé.');
        }

        // ouvre la session, puis va sur la page demandée au départ (voir LoginFormAuthenticator)
        return $userAuthenticator->authenticateUser($relie, $authenticator, $request);
    }

    /**
     * Relie un compte Google au membre connecté.
     */
    private function relier(User $membre, ?User $relie, string $googleId, EntityManagerInterface $entityManager): Response
    {
        if ($relie && $relie !== $membre) {
            $this->addFlash('danger', 'Ce compte Google est déjà relié à un autre membre.');
        } else {
            $membre->setGoogleId($googleId);
            $entityManager->flush();
            $this->addFlash('success', 'Ton compte Google est relié. Tu peux maintenant te connecter avec lui.');
        }

        return $this->redirectToRoute('app_account');
    }

    /**
     * L'adresse complète du retour, par exemple http://localhost:8000/connexion/google/retour
     */
    private function adresseRetour(): string
    {
        return $this->generateUrl('app_google_retour', [], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
