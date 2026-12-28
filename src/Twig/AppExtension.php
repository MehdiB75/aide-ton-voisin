<?php

namespace App\Twig;

use App\Entity\Category;
use App\Entity\User;
use App\EventListener\LangueListener;
use App\Repository\MessageRepository;
use App\Service\Arrondissement;
use App\Service\Demo;
use App\Service\GoogleConnexion;
use Symfony\Component\Security\Core\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Fonctions ajoutées à Twig, utilisables dans tous les modèles.
 */
class AppExtension extends AbstractExtension
{
    // Un mot du nom de la catégorie => [icône de _icone.html.twig, illustration des annonces sans photo].
    // Pour une nouvelle catégorie créée dans l'administration, il suffit d'ajouter une ligne ici.
    private const CATEGORIES = [
        'devoir' => ['devoirs', 'categories/devoirs.svg'],
        'langue' => ['langue', 'categories/cafe.jpg'],
        'anim' => ['animaux', 'categories/animaux.svg'],
        'enfant' => ['enfants', 'garde-enfants.jpg'],
        'travaux' => ['travaux', 'travaux.jpg'],
        'plomb' => ['plomberie', 'plombier.jpg'],
        'matériel' => ['materiel', 'categories/materiel.svg'],
        'sport' => ['sport', 'categories/sport.svg'],
        'cuisine' => ['cuisine', 'categories/cuisine.svg'],
        'démarche' => ['demarches', 'categories/demarches.svg'],
        'informatique' => ['informatique', 'categories/informatique.svg'],
        'jardin' => ['jardinage', 'categories/jardinage.svg'],
        'musique' => ['musique', 'categories/musique.svg'],
    ];

    private $security;
    private $messageRepository;
    private $google;
    private $arrondissement;
    private $demo;

    public function __construct(Security $security, MessageRepository $messageRepository, GoogleConnexion $google, Arrondissement $arrondissement, Demo $demo)
    {
        $this->security = $security;
        $this->messageRepository = $messageRepository;
        $this->google = $google;
        $this->arrondissement = $arrondissement;
        $this->demo = $demo;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('messages_non_lus', [$this, 'messagesNonLus']),
            // la connexion avec Google est-elle réglée dans .env.local ?
            new TwigFunction('google_active', [$this->google, 'estActive']),
            // le mode démonstration (voir src/Service/Demo.php)
            new TwigFunction('demo_active', [$this->demo, 'estActive']),
            new TwigFunction('compte_partage', [$this->demo, 'estComptePartage']),
            new TwigFunction('autres_profils', [$this->demo, 'autresProfils']),
            new TwigFunction('icone_categorie', [$this, 'iconeCategorie']),
            new TwigFunction('image_categorie', [$this, 'imageCategorie']),
            // "Paris 18e" dans la langue de la page, ou seulement les lettres après le numéro
            new TwigFunction('arrondissement', [$this->arrondissement, 'nom']),
            new TwigFunction('suffixe', [$this->arrondissement, 'suffixe']),
            new TwigFunction('langues', [$this, 'langues']),
        ];
    }

    /**
     * Nombre de messages non lus du membre connecté, affiché dans le menu
     */
    public function messagesNonLus(): int
    {
        $membre = $this->security->getUser();

        return $membre instanceof User ? $this->messageRepository->countNonLus($membre) : 0;
    }

    /**
     * Les langues du site : ['en' => 'English', 'es' => 'Español', ...]
     */
    public function langues(): array
    {
        return LangueListener::LANGUES;
    }

    /**
     * Le nom de l'icône d'une catégorie, à donner à layout/_icone.html.twig
     */
    public function iconeCategorie(Category $category): string
    {
        return $this->visuels($category)[0];
    }

    /**
     * L'illustration d'une annonce sans photo, rangée dans public/assets/img
     */
    public function imageCategorie(Category $category): string
    {
        return $this->visuels($category)[1];
    }

    /**
     * L'icône et l'illustration d'une catégorie
     */
    private function visuels(Category $category): array
    {
        foreach (self::CATEGORIES as $mot => $visuels) {
            // mb_stripos cherche le mot dans le nom, sans tenir compte des majuscules
            if (false !== mb_stripos((string) $category->getName(), $mot)) {
                return $visuels;
            }
        }

        // catégorie inconnue : une icône neutre et les immeubles de l'accueil
        return ['liste', 'immeubles.svg'];
    }
}
