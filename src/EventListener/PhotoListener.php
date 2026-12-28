<?php

namespace App\EventListener;

use App\Entity\Annonce;
use App\Entity\User;
use App\Service\PhotoManager;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Event\LifecycleEventArgs;
use Doctrine\ORM\Events;

/**
 * Quand un membre ou une annonce est supprimé (sur le site ou dans l'administration),
 * sa photo est supprimée du disque.
 */
class PhotoListener implements EventSubscriberInterface
{
    private $photoManager;

    public function __construct(PhotoManager $photoManager)
    {
        $this->photoManager = $photoManager;
    }

    public function getSubscribedEvents(): array
    {
        return [Events::postRemove];
    }

    public function postRemove(LifecycleEventArgs $args): void
    {
        $objet = $args->getObject();

        if ($objet instanceof User) {
            $this->photoManager->supprimer($objet->getPhoto(), PhotoManager::PROFILS);
        } elseif ($objet instanceof Annonce) {
            $this->photoManager->supprimer($objet->getPhoto(), PhotoManager::ANNONCES);
        }
    }
}
