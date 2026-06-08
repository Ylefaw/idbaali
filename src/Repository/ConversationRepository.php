<?php

namespace App\Repository;

use App\Entity\Conversation;
use App\Entity\Offre;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Conversation>
 */
class ConversationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Conversation::class);
    }

    /**
     * @return Conversation[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.participant1 = :user OR c.participant2 = :user')
            ->setParameter('user', $user)
            ->orderBy('c.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findBetweenUsers(User $user1, User $user2, ?Offre $offre = null): ?Conversation
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere(
                '(c.participant1 = :u1 AND c.participant2 = :u2) OR (c.participant1 = :u2 AND c.participant2 = :u1)'
            )
            ->setParameter('u1', $user1)
            ->setParameter('u2', $user2);

        if ($offre !== null) {
            $qb->andWhere('c.offre = :offre')->setParameter('offre', $offre);
        }

        return $qb->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    public function countUnreadForUser(User $user): int
    {
        return (int) $this->getEntityManager()->createQuery(
            'SELECT COUNT(m.id) FROM App\Entity\MessageInterne m
             JOIN m.conversation c
             WHERE m.expediteur != :user AND m.lu = false
             AND (c.participant1 = :user OR c.participant2 = :user)'
        )
            ->setParameter('user', $user)
            ->getSingleScalarResult();
    }
}
