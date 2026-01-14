<?php

namespace App\Repository;

use App\Entity\Matchs;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Equipe;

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
        $matchs = $this->createQueryBuilder('m')
        ->select('m.id, m.score, m.commentaire, m.statusMatchId, m.forfaitEquipeA, m.forfaitEquipeB, m.horaire, 
                  ea.nom AS equipeA, eb.nom AS equipeB, ea.seqId AS statusA, eb.seqId AS statusB,
                  ea.dateCreation AS dateA, eb.dateCreation AS dateB')
        ->join('App\Entity\Equipe', 'ea', 'WITH', 'ea.id = m.equipeAId')
        ->join('App\Entity\Equipe', 'eb', 'WITH', 'eb.id = m.equipeBId')
        ->where('m.competitionId = :cid')
        ->andWhere('m.statusMatchId != 2')
        ->setParameter('cid', $competitionId)
        ->orderBy('m.id', 'ASC')
        ->getQuery()
        ->getArrayResult();
        foreach ($matchs as &$m) {
            [$scoreA, $scoreB] = explode('-', $m['score'] ?? '0-0');
            $m['scoreA'] = (int) $scoreA;
            $m['scoreB'] = (int) $scoreB;
        }
        $finaleExiste = false;
        $petiteFinaleExiste = false;
        foreach ($matchs as $m) {
            if ($m['commentaire'] === 'FINALE') {
                $finaleExiste = true;
            }
            if ($m['commentaire'] === 'PETITE') {
                $petiteFinaleExiste = true;
            }
        }
        $matchsFiltrés = array_filter($matchs, function ($m) use ($finaleExiste, $petiteFinaleExiste) {
            if ($finaleExiste || $petiteFinaleExiste) {
                return in_array($m['commentaire'], ['FINALE', 'PETITE']);
            }
            return true;
        });

        return array_values($matchsFiltrés);
    }
    public function trouveEquipesParCompetitionPagine(int $competitionId, int $limit, int $offset): array
    {
        $matchs = $this->createQueryBuilder('m')
            ->select('m.id, m.score, m.commentaire, m.forfaitEquipeA, m.forfaitEquipeB, m.statusMatchId, m.horaire,
                 ea.nom AS equipeA, eb.nom AS equipeB, ea.seqId AS statusA, eb.seqId AS statusB, ea.dateCreation AS dateA, eb.dateCreation AS dateB')
            ->join('App\Entity\Equipe', 'ea', 'WITH', 'ea.id = m.equipeAId')
            ->join('App\Entity\Equipe', 'eb', 'WITH', 'eb.id = m.equipeBId')
            ->where('m.competitionId = :cid')
            ->setParameter('cid', $competitionId)
            ->orderBy('m.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        foreach ($matchs as &$m) {
            [$scoreA, $scoreB] = explode('-', $m['score']);
            $m['scoreA'] = (int) $scoreA;
            $m['scoreB'] = (int) $scoreB;
        }

        return $matchs;
    }

    public function countByCompetition(int $competitionId): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->where('m.competitionId = :cid')
            ->setParameter('cid', $competitionId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function tousLesMatchsTermines(int $competitionId): bool
    {
        $qb = $this->createQueryBuilder('m')
        ->select('COUNT(m.id)')
        ->join('App\Entity\Equipe', 'ea', 'WITH', 'ea.id = m.equipeAId')
        ->join('App\Entity\Equipe', 'eb', 'WITH', 'eb.id = m.equipeBId')
        ->where('m.competitionId = :cid')
        ->andWhere('m.statusMatchId != 3')
        ->andWhere('ea.seqId = 1')
        ->andWhere('eb.seqId = 1')
        ->setParameter('cid', $competitionId);

        return (int) $qb->getQuery()->getSingleScalarResult() === 0;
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
