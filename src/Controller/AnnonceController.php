<?php

namespace App\Controller;

use App\Entity\Annonce;
use App\Form\AnnonceType;
use App\Repository\AnnonceRepository;
use App\Repository\CategoryRepository;
use App\Security\Voter\AnnonceVoter;
use App\Service\PhotoManager;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Lire, créer, modifier, supprimer et aimer des annonces. Il faut être connecté
 * (voir access_control dans security.yaml).
 *
 * @Route("/annonce")
 */
class AnnonceController extends AbstractController
{
    private $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    /**
     * Liste des annonces, avec un filtre par texte, par arrondissement et par catégorie :
     * /annonce/?q=perceuse&arrondissement=18&categorie=2
     *
     * @Route("/", name="app_annonce_index", methods={"GET"})
     */
    public function index(Request $request, AnnonceRepository $annonceRepository, CategoryRepository $categoryRepository): Response
    {
        // (int) transforme une valeur absente ou fantaisiste en 0 = pas de filtre
        $district = (int) $request->query->get('arrondissement');
        if ($district < 1 || $district > 20) {
            // numéro impossible : on fait comme s'il n'y avait pas de filtre
            $district = null;
        }

        $categoryId = (int) $request->query->get('categorie');
        // la catégorie choisie, ou null si elle n'existe pas
        $category = $categoryId ? $categoryRepository->find($categoryId) : null;

        // le texte tapé dans la barre de recherche, 100 caractères au maximum
        $texte = $request->query->all()['q'] ?? '';
        // is_string : une adresse bricolée (?q[]=...) enverrait un tableau
        $texte = is_string($texte) ? mb_substr(trim($texte), 0, 100) : '';

        return $this->render('annonce/index.html.twig', [
            // la requête SQL est écrite dans AnnonceRepository
            'annonces' => $annonceRepository->search($district, $category, $texte),
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'totaux' => $annonceRepository->countByDistrict($category, $texte),
            'texte' => $texte,
            'district' => $district,
            'category' => $category,
        ]);
    }

    /**
     * Créer une annonce. GET affiche le formulaire, POST l'enregistre.
     *
     * @Route("/new", name="app_annonce_new", methods={"GET", "POST"})
     */
    public function new(Request $request, AnnonceRepository $annonceRepository, PhotoManager $photoManager): Response
    {
        $annonce = new Annonce();
        //SetUser GetUser pour auto incrémentation ID_USER
        $annonce->setUser($this->getUser());
        //l'e-mail du membre est gardé pour les administrateurs seulement : le site ne l'affiche jamais
        $annonce->setContact($this->getUser()->getEmail());

        // relie le formulaire à l'annonce, puis lit les données envoyées
        $form = $this->createForm(AnnonceType::class, $annonce);
        $form->handleRequest($request);

        // les règles de validation sont dans l'entité Annonce (@Assert)
        if ($form->isSubmitted() && $form->isValid() && $this->gererPhoto($form, $annonce, $photoManager)) {
            // true = enregistrer tout de suite en base (flush)
            $annonceRepository->add($annonce, true);
            $this->addFlash('success', 'Ton annonce est en ligne. Merci pour tes voisins !');

            // 303 (SEE_OTHER) : le navigateur va sur la page de l'annonce, et la recharger ne crée pas de doublon
            return $this->redirectToRoute('app_annonce_show', ['id' => $annonce->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('annonce/new.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Une annonce. Symfony la cherche avec l'id de l'adresse, sinon erreur 404.
     *
     * @Route("/{id<\d+>}", name="app_annonce_show", methods={"GET"})
     */
    public function show(Annonce $annonce): Response
    {
        return $this->render('annonce/show.html.twig', [
            'annonce' => $annonce,
        ]);
    }

    /**
     * Modifier une annonce
     *
     * @Route("/{id<\d+>}/edit", name="app_annonce_edit", methods={"GET", "POST"})
     */
    public function edit(Request $request, Annonce $annonce, AnnonceRepository $annonceRepository, PhotoManager $photoManager): Response
    {
        //seul l'auteur de l'annonce (ou un admin) peut la modifier, sinon erreur 403
        $this->denyAccessUnlessGranted(AnnonceVoter::GERER, $annonce);

        // le formulaire arrive déjà rempli, car l'annonce existe
        $form = $this->createForm(AnnonceType::class, $annonce);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->gererPhoto($form, $annonce, $photoManager)) {
            $annonceRepository->add($annonce, true);
            $this->addFlash('success', 'Ton annonce a été modifiée.');

            return $this->redirectToRoute('app_annonce_show', ['id' => $annonce->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('annonce/edit.html.twig', [
            'annonce' => $annonce,
            'form' => $form,
        ]);
    }

    /**
     * Supprimer. En POST seulement : un simple lien ne peut pas effacer une annonce.
     *
     * @Route("/{id<\d+>}", name="app_annonce_delete", methods={"POST"})
     */
    public function delete(Request $request, Annonce $annonce, AnnonceRepository $annonceRepository): Response
    {
        $this->denyAccessUnlessGranted(AnnonceVoter::GERER, $annonce);

        // le jeton CSRF prouve que la demande vient d'un formulaire du site
        if ($this->isCsrfTokenValid('delete'.$annonce->getId(), $request->request->get('_token'))) {
            // la photo est effacée du disque par PhotoListener
            $annonceRepository->remove($annonce, true);
            $this->addFlash('success', 'L\'annonce a été supprimée.');
        }

        return $this->redirectToRoute('app_account', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * J'aime / je n'aime plus. En JavaScript, on reçoit juste le nouveau total (voir app.js).
     *
     * @Route("/{id<\d+>}/aimer", name="app_annonce_like", methods={"POST"})
     */
    public function like(Request $request, Annonce $annonce, AnnonceRepository $annonceRepository): Response
    {
        $membre = $this->getUser();

        // pas de like sur sa propre annonce, et le jeton prouve que le clic vient du site
        if ($annonce->getUser() === $membre || !$this->isCsrfTokenValid('like'.$annonce->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        // true si le membre n'aimait pas encore l'annonce : ce clic ajoute donc un like
        $aime = !$annonce->getLikes()->contains($membre);
        // condition ? si vrai : si faux
        $aime ? $annonce->addLike($membre) : $annonce->removeLike($membre);
        $annonceRepository->add($annonce, true);

        // appel depuis app.js : on répond avec des données (JSON), pas avec une page
        if ($request->isXmlHttpRequest()) {
            return $this->json(['aime' => $aime, 'total' => $annonce->getLikes()->count()]);
        }

        // sans JavaScript : on revient sur l'annonce
        return $this->redirectToRoute('app_annonce_show', ['id' => $annonce->getId()], Response::HTTP_SEE_OTHER);
    }

    /**
     * Enregistre la nouvelle photo, ou retire l'ancienne si la case est cochée.
     * Renvoie false si la photo est illisible, avec un message dans le formulaire.
     */
    private function gererPhoto(FormInterface $form, Annonce $annonce, PhotoManager $photoManager): bool
    {
        // null si aucun fichier n'a été choisi
        $fichier = $form->get('photo')->getData();
        // has() : la case n'existe que si l'annonce a déjà une photo
        $retirer = $form->has('retirer_photo') && $form->get('retirer_photo')->getData();

        if ($fichier || $retirer) {
            // on retient l'ancienne photo pour l'effacer une fois la nouvelle prête
            $ancienne = $annonce->getPhoto();
            try {
                $annonce->setPhoto($fichier ? $photoManager->enregistrerAnnonce($fichier->getPathname()) : null);
            } catch (\InvalidArgumentException $e) {
                // image abîmée : message sous le champ, et l'annonce n'est pas enregistrée
                $form->get('photo')->addError(new FormError($this->translator->trans($e->getMessage())));

                return false;
            }
            $photoManager->supprimer($ancienne, PhotoManager::ANNONCES);
        }

        return true;
    }
}
