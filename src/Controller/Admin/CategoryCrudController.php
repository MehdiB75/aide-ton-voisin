<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Gestion des catégories dans l'administration.
 * CRUD = Create, Read, Update, Delete (créer, lire, modifier, supprimer).
 */
class CategoryCrudController extends AbstractCrudController
{
    private $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    // Les textes de la page et l'ordre de la liste
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('catégorie')
            ->setEntityLabelInPlural('Catégories')
            ->setDefaultSort(['name' => 'ASC']);
    }

    // Les colonnes de la liste et les champs du formulaire
    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('name', 'Nom de la catégorie'),
            AssociationField::new('annonces', 'Annonces')->hideOnForm(),
        ];
    }

    //une catégorie qui contient des annonces ne peut pas être supprimée
    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (count($entityInstance->getAnnonces()) > 0) {
            $this->addFlash('danger', $this->translator->trans('La catégorie « %nom% » contient des annonces : déplace-les ou supprime-les d\'abord.', [
                // EasyAdmin affiche ce message comme du HTML : on protège le nom
                '%nom%' => htmlspecialchars((string) $entityInstance->getName()),
            ]));

            return;
        }

        // catégorie vide : EasyAdmin la supprime normalement
        parent::deleteEntity($entityManager, $entityInstance);
    }
}
