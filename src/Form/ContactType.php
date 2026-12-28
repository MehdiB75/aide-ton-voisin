<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

/**
 * Le formulaire de contact. Il n'est relié à aucune table : rien n'est enregistré.
 */
class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstname', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['autocomplete' => 'given-name'],
                'constraints' => new NotBlank() ])
            ->add('lastname',TextType::class, [
                   'label' => 'Nom',
                'attr' => ['autocomplete' => 'family-name'],
                'constraints' => new NotBlank() ])
            ->add('email', EmailType::class,  [
                'label' => 'E-mail',
                'attr' => ['autocomplete' => 'email'],
                'constraints' => [new NotBlank(), new Email()] ])
            ->add('content', TextareaType::class,[
                'label' => 'Message',
                'attr' => ['rows' => 6],
                'constraints' => new NotBlank() ])
            ->add('submit', SubmitType::class,[
                'label' => 'Envoyer' ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
        ]);
    }
}
