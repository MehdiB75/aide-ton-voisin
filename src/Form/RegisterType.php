<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;

/**
 * Le formulaire d'inscription. autocomplete aide le navigateur à remplir les champs.
 */
class RegisterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add("firstname", TextType::class, [
                "label" => "Ton prénom",
                "attr" => ["autocomplete" => "given-name"],
                "constraints" => [new NotBlank(), new Length(["min" => 2, "max" => 40])],
            ])
            ->add("lastname", TextType::class, [
                "label" => "Ton nom",
                "attr" => ["autocomplete" => "family-name"],
                "constraints" => [new NotBlank(), new Length(["min" => 2, "max" => 40])],
            ])
            ->add("email", EmailType::class, [
                "label" => "Ton e-mail",
                "attr" => ["autocomplete" => "email"],
                "constraints" => [new NotBlank(), new Email(), new Length(["max" => 50])],
            ])
            // RepeatedType : deux champs qui doivent contenir la même chose
            ->add('password', RepeatedType::class, [
                "type" => PasswordType::class,
                "invalid_message" => "Le mot de passe et la confirmation de mot de passe doivent être identiques",
                "label" => "Ton mot de passe",
                "required" => true,
                "constraints" => [
                    new NotBlank(["message" => "Choisis un mot de passe."]),
                    new Length(["min" => 8, "max" => 4096, "minMessage" => "Ton mot de passe doit contenir au moins {{ limit }} caractères."])
                ],
                "first_options" => [
                    "label" => "Mot de passe",
                    "help" => "8 caractères minimum.",
                    "attr" => ["autocomplete" => "new-password"]
                ],
                "second_options" => [
                    "label" => "Confirmer le mot de passe",
                    "attr" => ["autocomplete" => "new-password"]
                ]

            ])
            ->add("submit", SubmitType::class, [
                "label" => "Créer mon compte"
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // le formulaire remplit un objet User
            'data_class' => User::class,
        ]);
    }
}
