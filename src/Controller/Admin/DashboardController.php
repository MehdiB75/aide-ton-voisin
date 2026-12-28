<?php

namespace App\Controller\Admin;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Entity\User;
use App\Repository\AnnonceRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * La page d'accueil de l'administration (/admin), fournie par EasyAdmin.
 * Réservée à ROLE_ADMIN : voir security.yaml.
 */
class DashboardController extends AbstractDashboardController
{
    private $annonceRepository;
    private $categoryRepository;
    private $userRepository;

    public function __construct(AnnonceRepository $annonceRepository, CategoryRepository $categoryRepository, UserRepository $userRepository)
    {
        $this->annonceRepository = $annonceRepository;
        $this->categoryRepository = $categoryRepository;
        $this->userRepository = $userRepository;
    }

    /**
     * @Route("/admin", name="admin")
     */
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            // count([]) : compte toutes les lignes de la table
            'annonces' => $this->annonceRepository->count([]),
            'categories' => $this->categoryRepository->count([]),
            'membres' => $this->userRepository->count([]),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Aide ton voisin')
            ->setFaviconPath('assets/img/favicon.png');
    }

    // Les couleurs du site dans l'administration
    public function configureAssets(): Assets
    {
        return Assets::new()->addCssFile('assets/css/admin.css');
    }

    // Le menu de gauche. yield renvoie les lignes une par une.
    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');
        yield MenuItem::linkToCrud('Annonces', 'fas fa-bullhorn', Annonce::class);
        yield MenuItem::linkToCrud('Catégories', 'fas fa-tags', Category::class);
        yield MenuItem::linkToCrud('Membres', 'fas fa-users', User::class);
        yield MenuItem::linkToRoute('Retour au site', 'fas fa-arrow-left', 'app_home');
    }
}
