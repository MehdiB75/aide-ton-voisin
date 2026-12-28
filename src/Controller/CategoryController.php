<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Les catégories d'annonces. Toutes les adresses commencent par /category.
 *
 * @Route("/category")
 */
class CategoryController extends AbstractController
{
    /**
     * Liste des catégories
     *
     * @Route("/", name="app_category_index", methods={"GET"})
     */
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('category/index.html.twig', [
            // findBy([], ...) : aucun filtre, seulement un tri par nom de A à Z
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    /**
     * <\d+> n'accepte que des chiffres. Symfony cherche la catégorie qui a cet id,
     * et affiche une erreur 404 si elle n'existe pas.
     *
     * @Route("/{id<\d+>}", name="app_category_show", methods={"GET"})
     */
    public function show(Category $category): Response
    {
        //la page d'une catégorie = la liste des annonces, déjà filtrée
        return $this->redirectToRoute('app_annonce_index', ['categorie' => $category->getId()]);
    }
}
