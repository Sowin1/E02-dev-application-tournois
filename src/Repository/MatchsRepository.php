<?php

namespace App\Repository;

use App\Entity\Matchs;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Matchs>
 */
class MatchsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Matchs::class);
    }

    public function trouveEquipesParCompetition(int $competitionId): array
    {
        return $this->getEntityManager()->createQuery("
            SELECT 
                m.id AS id,
                m.score AS score,
                m.commentaire AS commentaire,
                ea.nom AS equipeA,
                eb.nom AS equipeB
            FROM App\Entity\Matchs m
            JOIN App\Entity\Equipe ea WITH ea.id = m.equipeAId
            JOIN App\Entity\Equipe eb WITH eb.id = m.equipeBId
            WHERE m.competitionId = :cid
        ")
            ->setParameter('cid', $competitionId)
            ->getArrayResult();
    }

    //    /**
    //     * @return Matchs[] Returns an array of Matchs objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('m.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Matchs
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
