<?php

namespace App\Repository;

use App\Entity\Question;
use App\Entity\Reponse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReponseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reponse::class);
    }

    public function findByQuestion(Question $question)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.question = :question')
            ->setParameter('question', $question)
            ->orderBy('r.estReponseAcceptee', 'DESC')
            ->addOrderBy('r.nombreUtiles', 'DESC')
            ->addOrderBy('r.dateCreation', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findApprouvees()
    {
        return $this->createQueryBuilder('r')
            ->join('r.question', 'q')
            ->andWhere('q.moderation = :moderation')
            ->setParameter('moderation', 'approuvee')
            ->orderBy('r.dateCreation', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }
}
