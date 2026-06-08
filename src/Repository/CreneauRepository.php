<?php

namespace App\Repository;

use App\Entity\Creneau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Creneau>
 */
class CreneauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Creneau::class);
    }

    /**
     * @return Creneau[]
     */
    public function findDisponibles(\DateTimeInterface $from, \DateTimeInterface $to, int $duree): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.disponible = :disponible')
            ->andWhere('c.duree = :duree')
            ->andWhere('c.horaire >= :from')
            ->andWhere('c.horaire <= :to')
            ->setParameter('disponible', true)
            ->setParameter('duree', $duree)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('c.horaire', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
