<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Entity\Question;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class QuestionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Question::class);
    }

    public function findPubliees()
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.statut = :statut')
            ->andWhere('q.moderation = :moderation')
            ->setParameter('statut', Question::STATUT_PUBLIEE)
            ->setParameter('moderation', Question::MODERATION_APPROUVEE)
            ->orderBy('q.dateCreation', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByCategorie(Categorie $categorie)
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.categorie = :categorie')
            ->andWhere('q.statut = :statut')
            ->andWhere('q.moderation = :moderation')
            ->setParameter('categorie', $categorie)
            ->setParameter('statut', Question::STATUT_PUBLIEE)
            ->setParameter('moderation', Question::MODERATION_APPROUVEE)
            ->orderBy('q.dateCreation', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByAuteur(User $auteur)
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.auteur = :auteur')
            ->setParameter('auteur', $auteur)
            ->orderBy('q.dateCreation', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findEnAttenteModerations()
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.moderation = :moderation')
            ->setParameter('moderation', Question::MODERATION_EN_ATTENTE)
            ->orderBy('q.dateCreation', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
}
