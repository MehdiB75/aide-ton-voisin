<?php

namespace App\Controller;


use App\Form\ChangePasswordType;
use App\Service\Demo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Changement de mot de passe d'un membre connecté.
 */
class AccountPasswordController extends AbstractController
{
    private $entityManager;
    public function __construct(EntityManagerInterface $entityManager){
        $this->entityManager = $entityManager;
    }

    /**
     * @Route("/mon-compte/modifier-le-mot-de-passe", name="app_account_password")
     */
    public function index(Request $request, UserPasswordHasherInterface $hasher, TranslatorInterface $translator, Demo $demo): Response
    {
        // toujours le membre connecté : impossible de viser le compte d'un autre
        $user = $this->getUser();

        // le compte de la démo sert à tout le monde : son mot de passe ne change pas
        if ($demo->estComptePartage($user)) {
            $this->addFlash('warning', 'Ce compte est partagé : son mot de passe ne peut pas être changé.');

            return $this->redirectToRoute('app_account');
        }

        // inscrit avec Google : pas de mot de passe actuel à demander
        $ancien = null !== $user->getPassword();

        $form = $this->createForm(ChangePasswordType::class, $user, ['ancien' => $ancien]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // compare le mot de passe tapé avec la version hachée de la base
            // le champ n'est pas dans User ("mapped" => false) : on le lit avec get()
            if (!$ancien || $hasher->isPasswordValid($user, (string) $form->get('old_password')->getData())) {
                $new_password = $form->get("new_password")->getData();
                $new_password = $hasher->hashPassword($user, $new_password);

                // flush() suffit : Doctrine connaît déjà ce membre, persist() est inutile
                $user->setPassword($new_password);

                $this->entityManager->flush();
                $this->addFlash('success', 'Ton mot de passe a bien été enregistré.');

                return $this->redirectToRoute('app_account', [], Response::HTTP_SEE_OTHER);
            }

            // mauvais mot de passe : le message s'affiche sous le champ, traduit par trans()
            $form->get('old_password')->addError(new FormError($translator->trans('Ton mot de passe actuel est incorrect.')));
        }

        return $this->renderForm('account/password.html.twig', [
            'form' => $form,
        ]);
    }
}
