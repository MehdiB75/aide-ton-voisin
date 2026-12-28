<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Security\LoginFormAuthenticator;
use App\Service\Demo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Le bouton "Essayer la démo" : connecte le visiteur au compte partagé (voir src/Service/Demo.php).
 */
class DemoController extends AbstractController
{
    use TargetPathTrait;

    /**
     * En POST avec un jeton CSRF, comme une vraie connexion.
     *
     * @Route("/demo", name="app_demo", methods={"POST"})
     */
    public function index(Request $request, Demo $demo, UserRepository $userRepository, UserAuthenticatorInterface $userAuthenticator, LoginFormAuthenticator $authenticator): Response
    {
        // sur un site normal, cette adresse n'existe pas
        if (!$demo->estActive()) {
            throw $this->createNotFoundException();
        }

        // déjà connecté : on ne change pas de compte
        if ($this->getUser()) {
            return $this->redirectToRoute('app_annonce_index', [], Response::HTTP_SEE_OTHER);
        }

        $membre = $userRepository->findOneBy(['email' => Demo::EMAIL]);
        if (!$membre || !$this->isCsrfTokenValid('demo', $request->request->get('_token'))) {
            $this->addFlash('danger', 'La démo n\'a pas pu s\'ouvrir. Réessaie dans un instant.');

            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        // la page demandée avant la connexion, par exemple une annonce. "main" : le pare-feu de security.yaml
        $page = $this->getTargetPath($request->getSession(), 'main') ?? $this->generateUrl('app_annonce_index');

        // ouvre la session
        $userAuthenticator->authenticateUser($membre, $authenticator, $request);

        return $this->redirect($page, Response::HTTP_SEE_OTHER);
    }
}
