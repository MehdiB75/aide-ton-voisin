<?php

namespace App\Security\Voter;

use App\Entity\Annonce;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

/**
 * Décide qui a le droit de modifier ou de supprimer une annonce :
 * le membre qui l'a écrite, ou un administrateur. Personne d'autre.
 */
class AnnonceVoter extends Voter
{
    public const GERER = 'ANNONCE_GERER';

    private $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    protected function supports(string $attribute, $subject): bool
    {
        // ce voter répond seulement à la question ANNONCE_GERER, posée sur une annonce
        return self::GERER === $attribute && $subject instanceof Annonce;
    }

    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // visiteur non connecté
        if (!$user instanceof User) {
            return false;
        }

        // l'auteur, ou un administrateur
        return $subject->getUser() === $user || $this->security->isGranted('ROLE_ADMIN');
    }
}
