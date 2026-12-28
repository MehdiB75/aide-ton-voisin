<?php

namespace App\Controller;

use App\Form\PhotoType;
use App\Service\PhotoManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Photo de profil. Chacun ne change que la sienne : on utilise toujours $this->getUser().
 *
 * @Route("/mon-compte/photo")
 */
class AccountPhotoController extends AbstractController
{
    private $entityManager;
    private $photoManager;

    public function __construct(EntityManagerInterface $entityManager, PhotoManager $photoManager)
    {
        $this->entityManager = $entityManager;
        $this->photoManager = $photoManager;
    }

    /**
     * Afficher le formulaire et enregistrer la photo envoyée
     *
     * @Route("", name="app_account_photo", methods={"GET", "POST"})
     */
    public function index(Request $request, TranslatorInterface $translator): Response
    {
        // petit formulaire d'un seul champ, construit ici plutôt que dans une classe à part
        $form = $this->createFormBuilder()
            ->add('photo', PhotoType::class, ['label' => 'Choisir une photo'])
            ->add('submit', SubmitType::class, ['label' => 'Enregistrer la photo'])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // le fichier envoyé, rangé par PHP dans un dossier temporaire
            $fichier = $form->get('photo')->getData();

            try {
                if (!$fichier) {
                    throw new \InvalidArgumentException('Choisis une photo.');
                }

                // PhotoManager recadre l'image et renvoie le nom du fichier créé
                $this->changer($this->photoManager->enregistrerProfil($fichier->getPathname()));
                $this->addFlash('success', 'Ta photo de profil a été enregistrée.');

                return $this->redirectToRoute('app_account', [], Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException $e) {
                // aucun fichier, ou image illisible : le message s'affiche sous le champ
                $form->get('photo')->addError(new FormError($translator->trans($e->getMessage())));
            }
        }

        return $this->renderForm('account/photo.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Retirer la photo. En POST avec un jeton CSRF, comme toute suppression.
     *
     * @Route("/supprimer", name="app_account_photo_delete", methods={"POST"})
     */
    public function delete(Request $request): Response
    {
        if ($this->isCsrfTokenValid('supprimer-photo', $request->request->get('_token'))) {
            $this->changer(null);
            $this->addFlash('success', 'Ta photo de profil a été supprimée.');
        }

        return $this->redirectToRoute('app_account', [], Response::HTTP_SEE_OTHER);
    }

    // Remplace la photo en base, puis efface l'ancienne du disque
    private function changer(?string $photo): void
    {
        $ancienne = $this->getUser()->getPhoto();
        $this->getUser()->setPhoto($photo);
        $this->entityManager->flush();
        $this->photoManager->supprimer($ancienne, PhotoManager::PROFILS);
    }
}
