<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

/**
 * Champ "choisir une photo", avec ses règles. Utilisé pour le profil et pour les annonces.
 */
class PhotoType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // le fichier n'est pas rangé tel quel dans l'entité : voir PhotoManager
            'mapped' => false,
            'help' => 'JPEG ou PNG, 8 Mo maximum.',
            'attr' => ['accept' => 'image/jpeg,image/png'],
            'constraints' => [
                new Image([
                    'maxSize' => '8M',
                    'mimeTypes' => ['image/jpeg', 'image/png'],
                    'maxPixels' => 30000000,
                    'detectCorrupted' => false,
                    'mimeTypesMessage' => 'Choisis une photo au format JPEG ou PNG.',
                    'maxSizeMessage' => 'Cette photo est trop lourde : {{ limit }} Mo maximum.',
                    'maxPixelsMessage' => 'Cette photo est trop grande : 30 millions de pixels maximum.',
                    'uploadIniSizeErrorMessage' => 'Cette photo est trop lourde pour le serveur.',
                ]),
            ],
        ]);
    }

    public function getParent(): string
    {
        return FileType::class;
    }
}
