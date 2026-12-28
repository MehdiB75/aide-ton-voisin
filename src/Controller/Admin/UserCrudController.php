<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Gestion des membres dans l'administration.
 * CRUD = Create, Read, Update, Delete (créer, lire, modifier, supprimer).
 */
class UserCrudController extends AbstractCrudController
{
    private $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    // Les textes de la page et l'ordre de la liste
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('membre')
            ->setEntityLabelInPlural('Membres')
            ->setDefaultSort(['lastname' => 'ASC']);
    }

    // Les colonnes de la liste et les champs du formulaire
    public function configureFields(string $pageName): iterable
    {
        return [
            // visible dans la liste, mais chacun change sa photo depuis son compte
            ImageField::new('photo', 'Photo')->setBasePath('uploads/profils')->hideOnForm(),
            TextField::new('firstname', 'Prénom'),
            TextField::new('lastname', 'Nom'),
            EmailField::new('email', 'E-mail'),
            //demandé à la création seulement : ensuite, chacun gère son mot de passe
            TextField::new('password', 'Mot de passe')->setFormType(PasswordType::class)->onlyWhenCreating(),
            ChoiceField::new('roles', 'Droits')
                ->setChoices(['Administrateur' => 'ROLE_ADMIN', 'Membre' => 'ROLE_USER'])
                ->allowMultipleChoices(),
        ];
    }

    //le mot de passe est chiffré avant d'être enregistré, comme à l'inscription
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $entityInstance->setPassword($this->hasher->hashPassword($entityInstance, $entityInstance->getPassword()));

        parent::persistEntity($entityManager, $entityInstance);
    }
}
