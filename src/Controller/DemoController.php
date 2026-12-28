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
 * Le bouton "Essayer la démo", et le passage d'un profil à l'autre dans le bandeau.
 * Les comptes partagés sont dans src/Service/Demo.php.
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

        // connecté à son propre compte : on ne le remplace pas
        $dejaEnDemo = $demo->estComptePartage($this->getUser());
        if ($this->getUser() && !$dejaEnDemo) {
            return $this->redirectToRoute('app_annonce_index', [], Response::HTTP_SEE_OTHER);
        }

        // sans profil précisé, c'est le premier de la liste
        $membre = $userRepository->findOneBy(['email' => $demo->email((string) $request->request->get('profil'))]);
        if (!$membre || !$this->isCsrfTokenValid('demo', $request->request->get('_token'))) {
            $this->addFlash('danger', 'La démo n\'a pas pu s\'ouvrir. Réessaie dans un instant.');

            return $this->redirectToRoute($dejaEnDemo ? 'app_home' : 'app_login', [], Response::HTTP_SEE_OTHER);
        }

        if ($dejaEnDemo) {
            // on change de profil : la messagerie montre la conversation de l'autre côté
            $page = $this->generateUrl('app_message_index');
        } else {
            // la page demandée avant la connexion, par exemple une annonce. "main" : le pare-feu de security.yaml
            $page = $this->getTargetPath($request->getSession(), 'main') ?? $this->generateUrl('app_annonce_index');
        }

        // ouvre la session
        $userAuthenticator->authenticateUser($membre, $authenticator, $request);

        return $this->redirect($page, Response::HTTP_SEE_OTHER);
    }
}
