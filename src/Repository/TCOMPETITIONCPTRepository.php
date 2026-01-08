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
        SELECT c AS competition, e AS equipe
        FROM App\Entity\TCOMPETITIONCPT c
        LEFT JOIN App\Entity\Equipe e WITH e.competitionId = c.id
        WHERE c.id = :competitionId
        ORDER BY e.id
        '
        )->setParameter('competitionId', $Id);

        $rows = $query->getResult(Query::HYDRATE_ARRAY);

        $data = [
            'competition' => null,
            'equipes' => [],
        ];

        foreach ($rows as $row) {
            if ($data['competition'] === null) {
                $data['competition'] = $row['competition'];
            }

            if ($row['equipe'] !== null) {
                $data['equipes'][] = $row['equipe'];
            }
        }

        return $data;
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
}
