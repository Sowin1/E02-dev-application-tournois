<?php

namespace App\Repository;

use App\Entity\TCOMPETITIONCPT;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TCOMPETITIONCPT>
 */
class TCOMPETITIONCPTRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TCOMPETITIONCPT::class);
    }

    //    /**
    //     * @return TCOMPETITIONCPT[] Returns an array of TCOMPETITIONCPT objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?TCOMPETITIONCPT
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    /**
    * @return TCompetitionCPT[]
    */
    public function getAll(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneById($Id): ?TCOMPETITIONCPT
    {
            return $this->createQueryBuilder('t')
                ->andWhere('t.id = :id')
                ->setParameter('id', $Id)
                ->getQuery()
                ->getOneOrNullResult()
            ;
    }
    public function getAllWithEquipes(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('App\Entity\Equipe', 'e', 'WITH', 'e.CPT_Id = c.CPT_Id')
            ->addSelect('e')
            ->getQuery()
            ->getResult();
    }   
}
