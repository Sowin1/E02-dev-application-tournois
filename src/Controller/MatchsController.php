<?php

namespace App\Controller;

use App\Entity\Matchs;
use App\Entity\Equipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;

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
        $matchsAvecNoms = [];
        foreach ($matchs as $match) {
            $matchsAvecNoms[] = [
                'id' => $match->getId(),
                'equipeA' => $em->getRepository(Equipe::class)->find($match->getEquipeAId()),
                'equipeB' => $em->getRepository(Equipe::class)->find($match->getEquipeBId()),
                'score' => $match->getScore(),
                'commentaire' => $match->getCommentaire(),
            ];
        }

        return $this->render('matchs/index.html.twig', [
            'matchs' => $matchsAvecNoms,
            'competitionId' => $competitionId,
        ]);
    }

    public function genererMatchsAleatoires(
        int $competitionId,
        EntityManagerInterface $em
    ): Response {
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

    #[Route('/matchs/{competitionId}/scores', name: 'app_matchs_scores')]
    public function scores(int $competitionId, EntityManagerInterface $em): Response
    {
        $matchs = $em->getRepository(Matchs::class)->findBy(['competitionId' => $competitionId]);
        $matchsAvecNoms = [];
        foreach ($matchs as $match) {
            $matchsAvecNoms[] = [
                'id' => $match->getId(),
                'equipeA' => $em->getRepository(Equipe::class)->find($match->getEquipeAId()),
                'equipeB' => $em->getRepository(Equipe::class)->find($match->getEquipeBId()),
                'score' => $match->getScore(),
                'commentaire' => $match->getCommentaire(),
            ];
        }

        return $this->render(view: 'matchs/score.html.twig', parameters: [
            'matchs' => $matchsAvecNoms,
            'competitionId' => $competitionId
        ]);
    }

    #[Route('/matchs/{id}/score/maj', name: 'app_score_maj', methods: ['POST'])]
    public function majScore(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $match = $em->getRepository(className: Matchs::class)->find(id: $id);

        if (!$match) {
            throw $this->createNotFoundException('Match introuvable');
        }

        $nouveauScore = $request->request->get('score');
        if ($nouveauScore) {
            $match->setScore(score: $nouveauScore);
            $em->flush();
        }

        return $this->redirectToRoute(route: 'app_matchs', parameters: [
            'competitionId' => $match->getCompetitionId()
        ]);
    }

    #[Route('/matchs/{competitionId}/commentaire', name: 'app_matchs_comm')]
    public function commentaires(int $competitionId, EntityManagerInterface $em): Response
    {
        $matchs = $em->getRepository(Matchs::class)->findBy(['competitionId' => $competitionId]);
        $matchsAvecNoms = [];
        foreach ($matchs as $match) {
            $matchsAvecNoms[] = [
                'id' => $match->getId(),
                'equipeA' => $em->getRepository(Equipe::class)->find($match->getEquipeAId()),
                'equipeB' => $em->getRepository(Equipe::class)->find($match->getEquipeBId()),
                'score' => $match->getScore(),
                'commentaire' => $match->getCommentaire(),
            ];
        }

        return $this->render(view: 'matchs/commentaire.html.twig', parameters: [
            'matchs' => $matchsAvecNoms,
            'competitionId' => $competitionId
        ]);
    }

    #[Route('/matchs/{id}/commentaire/maj', name: 'app_comm_maj', methods: ['POST'])]
    public function majSCommentaires(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $match = $em->getRepository(className: Matchs::class)->find(id: $id);

        if (!$match) {
            throw $this->createNotFoundException('Match introuvable');
        }

        $nouveauCommentaire = $request->request->get('commentaire');
        if ($nouveauCommentaire) {
            $match->setCommentaire(commentaire: $nouveauCommentaire);
            $em->flush();
        }

        return $this->redirectToRoute(route: 'app_matchs', parameters: [
            'competitionId' => $match->getCompetitionId()
        ]);
    }
}
