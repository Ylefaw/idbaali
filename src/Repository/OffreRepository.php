<?php

namespace App\Repository;

use App\Entity\Offre;
use App\Entity\ReservationOffre;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Offre>
 */
class OffreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offre::class);
    }

    /**
     * @return Offre[]
     */
    public function findDisponibles(): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.statut = :statut')
            ->setParameter('statut', Offre::STATUT_DISPONIBLE)
            ->orderBy('o.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Offre[]
     */
    public function findValideesByUser(User $user): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.statut = :statut')
            ->andWhere('o.proprietaire = :user OR EXISTS (
                SELECT ro.id FROM App\Entity\ReservationOffre ro
                WHERE ro.offre = o AND ro.acheteur = :user AND ro.statut = :resStatut
            )')
            ->setParameter('statut', Offre::STATUT_VALIDEE)
            ->setParameter('user', $user)
            ->setParameter('resStatut', ReservationOffre::STATUT_VALIDEE)
            ->orderBy('o.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
