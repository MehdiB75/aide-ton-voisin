<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Le mode démonstration : un bouton connecte le visiteur à un compte partagé, sans inscription.
 * Il est éteint par défaut. Pour l'allumer : DEMO_ACTIVE=1 dans .env.local.
 */
class Demo
{
    // les adresses en @example.com sont réservées aux exemples : elles n'appartiennent à personne
    public const DOMAINE = '@example.com';

    // Les membres partagés par tous les visiteurs : début de l'e-mail => prénom affiché.
    // Le bouton ouvre le premier. Les deux se sont écrit : on peut lire leur conversation des deux côtés.
    public const PROFILS = [
        'farid' => 'Farid',
        'suzanne' => 'Suzanne',
    ];

    private $demoActive;

    public function __construct(bool $demoActive)
    {
        $this->demoActive = $demoActive;
    }

    public function estActive(): bool
    {
        return $this->demoActive;
    }

    /**
     * L'e-mail d'un profil. Un nom inconnu donne le premier profil.
     */
    public function email(string $profil): string
    {
        return (isset(self::PROFILS[$profil]) ? $profil : array_key_first(self::PROFILS)).self::DOMAINE;
    }

    /**
     * Ce membre est-il un compte partagé ? Personne ne doit pouvoir en bloquer l'accès aux autres.
     */
    public function estComptePartage(?UserInterface $membre): bool
    {
        if (!$this->demoActive || !$membre instanceof User) {
            return false;
        }

        foreach (array_keys(self::PROFILS) as $profil) {
            if ($this->email($profil) === $membre->getEmail()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Les profils que ce membre n'utilise pas, pour les liens du bandeau : ['suzanne' => 'Suzanne']
     */
    public function autresProfils(User $membre): array
    {
        return array_filter(self::PROFILS, function (string $profil) use ($membre) {
            return $this->email($profil) !== $membre->getEmail();
        }, ARRAY_FILTER_USE_KEY);
    }
}
