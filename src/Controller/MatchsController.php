<?php

namespace App\Controller;

use App\Entity\Matchs;
use App\Entity\Equipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MatchsController extends AbstractController
{
    #[Route('/matchs/{competitionId}', name: 'app_matchs', methods: ['GET'])]
    public function tousLesMatchs(
        int $competitionId,
        EntityManagerInterface $em
    ): Response {
        $matchs = $em->getRepository(Matchs::class)->findBy([
            'competitionId' => $competitionId,
        ]);

        return $this->render('matchs/index.html.twig', [
            'matchs' => $matchs,
        ]);
    }

    #[Route('/matchs/generer/{competitionId}', name: 'app_matchs_generer', methods: ['GET'])]
    public function genererMatchsAleatoires(
    int $competitionId,
    EntityManagerInterface $em): Response {
        $equipes = $em->getRepository(Equipe::class)
            ->findBy(['competitionId' => $competitionId]);

        if (count($equipes) < 2) {
            return new Response("Pas assez d'équipes pour générer des matchs");
        }
        $anciensMatchs = $em->getRepository(Matchs::class)
            ->findBy(['competitionId' => $competitionId]);
        foreach ($anciensMatchs as $match) {
            $em->remove($match);
        }
        $em->flush(); 

        for ($i = 0; $i < count($equipes); $i++) {
            for ($j = $i + 1; $j < count($equipes); $j++) {
                $equipeA = $equipes[$i];
                $equipeB = $equipes[$j];
                $match = new Matchs();
                $match->setEquipeAId($equipeA->getId());
                $match->setEquipeBId($equipeB->getId());
                $match->setCompetitionId($competitionId);
                $match->setScore('0-0');
                $match->setCommentaire('');

                $em->persist($match);
            }
        }

        $em->flush();

        return $this->redirectToRoute('app_matchs', [
            'competitionId' => $competitionId
        ]);
    }
}
