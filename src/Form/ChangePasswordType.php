<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;

/**
 * Le formulaire de changement de mot de passe.
 */
class ChangePasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // disabled : affiché pour information, mais non modifiable
            ->add('email', EmailType::class, [
                "disabled" => true,
                "label" => "Ton e-mail"
            ])
            ->add('firstname', TextType::class, [
                "disabled" => true,
                "label" => "Ton prénom"
            ] )
            ->add('lastname', TextType::class, [
                "disabled" => true,
                "label" => "Ton nom"
            ])
            // mapped false : ces champs n'existent pas dans User, le contrôleur les lit lui-même
            // RepeatedType : deux champs qui doivent contenir la même chose
            ->add('new_password', RepeatedType::class, [
                "type" => PasswordType::class,
                "mapped" => false,
                "invalid_message" => "Le mot de passe et la confirmation de mot de passe doivent être identiques",
                "label" => "Ton mot de passe",
                "required" => true,
                "constraints" => [
                    new NotBlank(["message" => "Choisis un mot de passe."]),
                    new Length(["min" => 8, "max" => 4096, "minMessage" => "Ton mot de passe doit contenir au moins {{ limit }} caractères."])
                ],
                "first_options" => [
                    "label" => "Ton nouveau mot de passe",
                    "attr" => ["autocomplete" => "new-password"]
                ],
                "second_options" => [
                    "label" => "Confirmer le nouveau mot de passe",
                    "attr" => ["autocomplete" => "new-password"]
                ]

            ])
            ->add("submit", SubmitType::class, [
                "label" => $options['ancien'] ? "Modifier" : "Enregistrer"
            ]);

        // un membre inscrit avec Google n'a pas encore de mot de passe à retaper
        if ($options['ancien']) {
            $builder->add('old_password', PasswordType::class, [
                "label" => "Ton mot de passe actuel",
                "attr" => ["autocomplete" => "current-password"],
                "mapped" => false,
                // au-dessus du nouveau mot de passe
                "priority" => 1
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            // faut-il demander le mot de passe actuel ? (choisi par AccountPasswordController)
            'ancien' => true,
        ]);
    }
}
