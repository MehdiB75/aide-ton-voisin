<?php

namespace App\Controller\Admin;

use App\Entity\Annonce;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

/**
 * Gestion des annonces dans l'administration.
 * CRUD = Create, Read, Update, Delete (créer, lire, modifier, supprimer).
 */
class AnnonceCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Annonce::class;
    }

    // Les textes de la page et l'ordre de la liste
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('annonce')
            ->setEntityLabelInPlural('Annonces')
            ->setDefaultSort(['id' => 'DESC']);
    }

    // Les colonnes de la liste et les champs du formulaire
    public function configureFields(string $pageName): iterable
    {
        return [
            // visible dans la liste ; la photo se change depuis la page de l'annonce
            ImageField::new('photo', 'Photo')->setBasePath('uploads/annonces')->hideOnForm(),
            TextField::new('title', 'Titre'),
            TextareaField::new('content', 'Description')->hideOnIndex(),
            AssociationField::new('category', 'Catégorie'),
            IntegerField::new('district', 'Arrondissement'),
            AssociationField::new('user', 'Membre'),
            EmailField::new('contact', 'E-mail de contact'),
        ];
    }
}
