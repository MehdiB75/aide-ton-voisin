<?php

namespace App\Form;

use App\Entity\Annonce;
use App\Entity\Category;
use App\Service\Arrondissement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

/**
 * Le formulaire d'une annonce, utilisé pour créer et pour modifier.
 * add(nom du champ, type de champ, options).
 */
class AnnonceType extends AbstractType
{
    private $arrondissement;

    public function __construct(Arrondissement $arrondissement)
    {
        $this->arrondissement = $arrondissement;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                "label" => "Titre",
                "attr" => ["placeholder" => "Ex. : Aide aux devoirs de maths, niveau collège", "maxlength" => 100]
            ])
            ->add('content',TextareaType::class, [
                "label" => "Description",
                "attr" => ["rows" => 6, "placeholder" => "Ce que tu proposes, tes disponibilités..."]
            ])
            // EntityType : une liste remplie avec les catégories de la base
            ->add('category', EntityType::class, [
                "label" => "Catégorie",
                'class' => Category::class,
                "choice_label" => "name",
                // les noms des catégories sont traduits dans translations/contenu.*.yaml
                "choice_translation_domain" => "contenu",
                "placeholder" => "Choisir..."
            ])
            ->add('district', ChoiceType::class, [
                "label" => "Arrondissement",
                "placeholder" => "Choisir...",
                // [1 => 1, 2 => 2, ... 20 => 20], affiché "Paris 1er", "Paris 2e"...
                "choices" => array_combine(range(1, 20), range(1, 20)),
                "choice_label" => function (int $numero) {
                    return $this->arrondissement->nom($numero);
                },
                // déjà écrit dans la bonne langue
                "choice_translation_domain" => false
            ])
            // champ réutilisable, avec ses règles : voir PhotoType
            ->add("photo", PhotoType::class, [
                "label" => "Photo (facultatif)",
                "required" => false
            ]);

        // la case "retirer la photo" n'apparaît que s'il y en a une
        $annonce = $options['data'] ?? null;
        if ($annonce && $annonce->getPhoto()) {
            $builder->add("retirer_photo", CheckboxType::class, [
                "label" => "Retirer la photo actuelle",
                "mapped" => false,
                "required" => false
            ]);
        }

        // ajouté en dernier pour rester sous la case ci-dessus
        $builder->add("submit", SubmitType::class, [
            "label" => "Valider"
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // le formulaire remplit un objet Annonce
            'data_class' => Annonce::class,
        ]);
    }
}
