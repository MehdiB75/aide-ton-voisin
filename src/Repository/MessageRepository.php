<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 *
 * @method Message|null find($id, $lockMode = null, $lockVersion = null)
 * @method Message|null findOneBy(array $criteria, array $orderBy = null)
 * @method Message[]    findAll()
 * @method Message[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    public function add(Message $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Le dernier message échangé avec chaque voisin, du plus récent au plus ancien.
     *
     * @return Message[]
     */
    public function findConversations(User $membre): array
    {
        // 1. le numéro du dernier message, pour chaque couple expéditeur / destinataire
        $ids = $this->createQueryBuilder('m')
            ->select('MAX(m.id)')
            ->where('m.sender = :membre OR m.recipient = :membre')
            ->setParameter('membre', $membre)
            ->groupBy('m.sender, m.recipient')
            ->getQuery()
            ->getSingleColumnResult();

        // 2. ces messages, avec les deux membres
        $messages = $this->createQueryBuilder('m')
            ->addSelect('s', 'r')
            ->join('m.sender', 's')
            ->join('m.recipient', 'r')
            ->where('m.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('m.id', 'DESC')
            ->getQuery()
            ->getResult();

        // 3. une seule ligne par voisin : on garde le message le plus récent
        $conversations = [];
        foreach ($messages as $message) {
            $voisin = $message->getSender() === $membre ? $message->getRecipient() : $message->getSender();
            if (!isset($conversations[$voisin->getId()])) {
                $conversations[$voisin->getId()] = $message;
            }
        }

        return array_values($conversations);
    }

    /**
     * Tous les messages entre deux membres, dans l'ordre où ils ont été écrits.
     *
     * @return Message[]
     */
    public function findConversation(User $membre, User $voisin): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('a')
            ->leftJoin('m.annonce', 'a')
            ->where('m.sender = :membre AND m.recipient = :voisin')
            ->orWhere('m.sender = :voisin AND m.recipient = :membre')
            ->setParameter('membre', $membre)
            ->setParameter('voisin', $voisin)
            ->orderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countNonLus(User $membre): int
    {
        return $this->count(['recipient' => $membre, 'readAt' => null]);
    }

    /**
     * Marque comme lus les messages reçus de ce voisin.
     */
    public function marquerLus(User $membre, User $voisin): void
    {
        $this->createQueryBuilder('m')
            ->update()
            ->set('m.readAt', ':maintenant')
            ->where('m.recipient = :membre AND m.sender = :voisin AND m.readAt IS NULL')
            ->setParameter('maintenant', new \DateTimeImmutable(), 'datetime_immutable')
            ->setParameter('membre', $membre)
            ->setParameter('voisin', $voisin)
            ->getQuery()
            ->execute();
    }
}
