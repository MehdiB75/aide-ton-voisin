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
    // le membre partagé par tous les visiteurs de la démo
    public const EMAIL = 'farid'.self::DOMAINE;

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
     * Ce membre est-il le compte partagé ? Personne ne doit pouvoir en bloquer l'accès aux autres.
     */
    public function estComptePartage(?UserInterface $membre): bool
    {
        return $this->demoActive && $membre instanceof User && self::EMAIL === $membre->getEmail();
    }
}
