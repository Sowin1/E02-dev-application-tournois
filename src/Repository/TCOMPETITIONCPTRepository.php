<?php

namespace App\Repository;

use App\Entity\TCOMPETITIONCPT;
use App\Entity\Equipe;
use Doctrine\ORM\Query;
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

    public function findCompetionInscription($Id): array
    {
        $query = $this->getEntityManager()->createQuery(
            '
        SELECT e
        FROM App\Entity\Equipe e
        WHERE e.competitionId = :competitionId
        ORDER BY e.id
        '
        )->setParameter('competitionId', $Id);

        return $query->getResult(Query::HYDRATE_ARRAY);
    }

    public function findCompetitionsWithEquipes(): array
    {
        $query = $this->getEntityManager()->createQuery(
            '
        SELECT c AS competition, e AS equipe
        FROM App\Entity\TCOMPETITIONCPT c
        LEFT JOIN App\Entity\Equipe e WITH e.competitionId = c.id
        ORDER BY c.id
        '
        );

        $rows = $query->getResult(Query::HYDRATE_ARRAY);

        $data = [];

        foreach ($rows as $row) {
            $competitionId = $row['competition']['id'];

            if (!isset($data[$competitionId])) {
                $data[$competitionId] = [
                    'competition' => $row['competition'],
                    'equipes' => [],
                ];
            }

            if ($row['equipe'] !== null) {
                $data[$competitionId]['equipes'][] = $row['equipe'];
            }
        }

        return array_values($data);
    }

    public function countCompetitionsSearch(string $q, string $field): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)');

        if ($q !== '') {
            $qLike = $q . '%';

            if ($field === 'nom') {
                $qb->andWhere('c.nom LIKE :q')->setParameter('q', $qLike);
            } elseif ($field === 'lieu') {
                $qb->andWhere('c.lieu LIKE :q')->setParameter('q', $qLike);
            } elseif ($field === 'description') {
                $qb->andWhere('c.description LIKE :q')->setParameter('q', $qLike);
            } else {
                $qb->andWhere('c.nom LIKE :q OR c.lieu LIKE :q OR c.description LIKE :q')
                ->setParameter('q', $qLike);
            }
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findCompetitionsSearch(string $q, string $field, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($q !== '') {
            $qLike = $q . '%';

            if ($field === 'nom') {
                $qb->andWhere('c.nom LIKE :q')->setParameter('q', $qLike);
            } elseif ($field === 'lieu') {
                $qb->andWhere('c.lieu LIKE :q')->setParameter('q', $qLike);
            } elseif ($field === 'description') {
                $qb->andWhere('c.description LIKE :q')->setParameter('q', $qLike);
            } else {
                $qb->andWhere('c.nom LIKE :q OR c.lieu LIKE :q OR c.description LIKE :q')
                ->setParameter('q', $qLike);
            }
        }

        return $qb->getQuery()->getResult();
    }
}
