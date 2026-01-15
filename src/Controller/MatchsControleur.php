<?php

namespace App\Controller;

use Symfony\Contracts\Translation\TranslatorInterface;
use App\Repository\CompetitionRepository;
use App\Repository\EquipeRepository;
use App\Entity\Competition;
use App\Entity\Matchs;
use App\Entity\Equipe;
use App\Repository\MatchsRepository;
use DateTime;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use phpDocumentor\Reflection\Types\Null_;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;

use function PHPUnit\Framework\matches;

final class MatchsControleur extends AbstractController
{
    #[Route('/matchs/{competitionId}', name: 'app_matchs', methods: ['GET'])]
    public function tousLesMatchs(
        int $competitionId,
        MatchsRepository $rep,
        CompetitionRepository $competitionRepository,
        EntityManagerInterface $em
    ): Response {
        $matchs = $rep->trouveEquipesParCompetition($competitionId);
        $classement = [];
        $pointsA = 0;
        $pointsB = 0;
        foreach ($matchs as $m) {
            if ($m['statusA'] != 1 || $m['statusB'] != 1) {
                continue;
            }
            if (!isset($classement[$m['equipeA']])) {
                $classement[$m['equipeA']] = [
                    'points' => 0,
                    'matchs' => 0,
                    'bp' => 0,
                    'bc' => 0,
                    'diff' => 0,
                    'dateCreation' => $m['dateA']
                ];
            }
            if (!isset($classement[$m['equipeB']])) {
                $classement[$m['equipeB']] = [
                    'points' => 0,
                    'matchs' => 0,
                    'bp' => 0,
                    'bc' => 0,
                    'diff' => 0,
                    'dateCreation' => $m['dateB']
                ];
            }
            if ($m['statusMatchId'] != 3) {
                continue;
            }
            if ($m['forfaitEquipeA'] == 1 && $m['forfaitEquipeB'] == 0) {
                $pointsA = -30;
                $classement[$m['equipeB']]['matchs']--;
            } elseif ($m['forfaitEquipeB'] == 1 && $m['forfaitEquipeA'] == 0) {
                $pointsB = -30;
                $classement[$m['equipeA']]['matchs']--;
            } elseif ($m['forfaitEquipeA'] == 1 && $m['forfaitEquipeB'] == 1) {
                $pointsA = -30;
                $pointsB = -30;
            } else {
                $scoreA = $m['scoreA'];
                $scoreB = $m['scoreB'];
                $classement[$m['equipeA']]['bp'] += $scoreA;
                $classement[$m['equipeA']]['bc'] += $scoreB;
                $classement[$m['equipeB']]['bp'] += $scoreB;
                $classement[$m['equipeB']]['bc'] += $scoreA;
                if ($m['scoreA'] > $m['scoreB']) {
                    $pointsA = 100;
                    $pointsB = 0;
                } elseif ($m['scoreA'] < $m['scoreB']) {
                    $pointsA = 0;
                    $pointsB = 100;
                } else {
                    $pointsA = 30;
                    $pointsB = 30;
                }
            }

            $classement[$m['equipeA']]['points'] += $pointsA;
            $classement[$m['equipeA']]['matchs']++;
            $classement[$m['equipeB']]['points'] += $pointsB;
            $classement[$m['equipeB']]['matchs']++;
        }
        foreach ($classement as $equipe => &$data) {
            $data['diff'] = $data['bp'] - $data['bc'];
            if ($data['matchs'] > 0) {
                $data['moyenne'] = round($data['points'] / $data['matchs'], 2);
            } else {
                $data['moyenne'] = 0;
            }
        }

        uasort($classement, function ($a, $b) {
            if ($a['points'] > $b['points']) {
                return -1;
            }
            if ($a['points'] < $b['points']) {
                return 1;
            }
            if ($a['diff'] > $b['diff']) {
                return -1;
            }
            if ($a['diff'] < $b['diff']) {
                return 1;
            }
            if ($a['bp'] > $b['bp']) {
                return -1;
            }
            if ($a['bp'] < $b['bp']) {
                return 1;
            }
            if ($a['dateCreation'] < $b['dateCreation']) {
                return -1;
            }
            if ($a['dateCreation'] > $b['dateCreation']) {
                return 1;
            }
            return 0;
        });

        $competitionRepo = $competitionRepository->trouveUnParId($competitionId);

        return $this->render('matchs/index.html.twig', [
            'matchs' => $matchs,
            'competitionId' => $competitionId,
            'classement' => $classement,
            'competition' => $competitionRepo
        ]);
    }

    #[Route('/matchs/{competitionId}/scores/update-all', name: 'app_scores_maj_all', methods: ['POST'])]
    public function updateAllScores(
        int $competitionId,
        Request $request,
        MatchsRepository $matchRepo,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        $scores = $request->request->all('scores');

        if (!$scores) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.no_scores'));
            return $this->redirectToRoute('app_matchs', ['competitionId' => $competitionId]);
        }

        $updated = 0;
        foreach ($scores as $matchId => $data) {
            $match = $matchRepo->find((int) $matchId);
            if (!$match) {
                continue;
            }

            $scoreA = isset($data['scoreA']) ? (int) $data['scoreA'] : 0;
            $scoreB = isset($data['scoreB']) ? (int) $data['scoreB'] : 0;

            $match->setScore($scoreA . '-' . $scoreB);
            $updated++;
        }

        $em->flush();
        $this->addFlash('success', $translator->trans('matchs_list.flash.scores_updated', ['%count%' => $updated]));

        return $this->redirectToRoute('app_matchs', ['competitionId' => $competitionId]);
    }



    #[Route('/matchs/{competitionId}/terminer-tout', name: 'app_matchs_terminer_tout', methods: ['POST'])]
    public function terminerTout(
        int $competitionId,
        EntityManagerInterface $em,
        MatchsRepository $matchRepo,
        TranslatorInterface $translator
    ): Response {
        $TERMINED_STATUS = 3;
        $matchs = $matchRepo->findBy(['competitionId' => $competitionId]);

        if (!$matchs) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.no_match_found'));
            return $this->redirectToRoute('app_matchs', ['competitionId' => $competitionId]);
        }

        $updated = 0;
        foreach ($matchs as $match) {
            if ($match->getStatusMatchId() === $TERMINED_STATUS) {
                continue;
            }
            $match->setStatusMatchId($TERMINED_STATUS);
            $updated++;
        }

        try {
            $em->flush();
            $this->addFlash('success', $translator->trans('matchs_list.flash.all_finished', ['%count%' => $updated]));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.error_finishing'));
            return $this->redirectToRoute('app_default');
        }

        return $this->redirectToRoute('app_matchs', ['competitionId' => $competitionId]);
    }

    #[Route('/matchs/{competitionId}/generer', name: 'app_matchs_generer')]
    public function genererMatchsAleatoires(
        int $competitionId,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_competition');
        } elseif ($user->getRole() != 1) {
            return $this->redirectToRoute('app_competition');
        }
        $equipes = $em->getRepository(Equipe::class)
            ->findBy(['competitionId' => $competitionId]);

        if (count($equipes) < 2) {
            return new Response($translator->trans('matchs_list.flash.not_enough_teams'));
        }
        $competition = $em->getRepository(Competition::class)->find($competitionId);
        $nbTerrains = $competition->getNbTerrain();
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
                $match->setForfaitEquipeA(0);
                $match->setForfaitEquipeB(0);
                $match->setScore('0-0');
                $match->setCommentaire('');
                $em->persist($match);
                $match->setTerrain(random_int(1, $nbTerrains));
            }
        }
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.generation_error'));
        }

        return $this->redirectToRoute('app_matchs', [
            'competitionId' => $competitionId
        ]);
    }

    #[Route('/matchs/{competitionId}/scores', name: 'app_matchs_scores')]
    public function scores(int $competitionId, MatchsRepository $rep): Response
    {
        return $this->render(view: 'matchs/score.html.twig', parameters: [
            'matchs' => $rep->trouveEquipesParCompetition($competitionId),
            'competitionId' => $competitionId
        ]);
    }

    #[Route('/matchs/{id}/score/maj', name: 'app_score_maj', methods: ['POST'])]
    public function majScore(int $id, Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $match = $em->getRepository(Matchs::class)->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $scoreEquipeA = $request->request->get('scoreA', 0);
        $scoreEquipeB = $request->request->get('scoreB', 0);

        if ($scoreEquipeA !== null && $scoreEquipeB !== null) {
            $match->setScore($scoreEquipeA . '-' . $scoreEquipeB);
            try {
                $em->flush();
            } catch (\Exception $e) {
                $this->addFlash('danger', $translator->trans('matchs_list.flash.score_update_error'));
                return $this->redirectToRoute('app_default');
            }
        }

        return $this->redirectToRoute('app_matchs', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{competitionId}/commentaire', name: 'app_matchs_comm', methods: ['GET'])]
    public function commentaires(
        int $competitionId,
        Request $request,
        MatchsRepository $rep
    ): Response {

        $matchs = $rep->trouveEquipesParCompetition($competitionId);

        return $this->render('matchs/commentaire.html.twig', [
            'matchs' => $matchs,
            'competitionId' => $competitionId,

        ]);
    }

    #[Route('/matchs/{id}/commentaire/maj', name: 'app_comm_maj', methods: ['POST'])]
    public function majSCommentaires(int $id, Request $request, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $match = $em->getRepository(Matchs::class)->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $nouveauCommentaire = $request->request->get('commentaire');
        if ($nouveauCommentaire) {
            $match->setCommentaire($nouveauCommentaire);
            try {
                $em->flush();
            } catch (\Exception $e) {
                $this->addFlash('danger', $translator->trans('matchs_list.flash.comment_update_error'));
                return $this->redirectToRoute('app_default');
            }
        }

        return $this->redirectToRoute('app_matchs_comm', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{id}/setForfaitA', name: 'app_equipe_forfaitA', methods: ['GET'])]
    public function mettreEquipeForfaitA(int $id, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $user = $this->getUser();
        if ($user == null || $user->getRole() != 1) {
            return $this->redirectToRoute('app_competition');
        }

        $match = $em->getRepository(Matchs::class)->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $match->setForfaitEquipeA(1);
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.forfeit_error_a'));
            return $this->redirectToRoute('app_default');
        }
        return $this->redirectToRoute('app_matchs', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{id}/setForfaitB', name: 'app_equipe_forfaitB', methods: ['GET'])]
    public function mettreEquipeForfaitB(int $id, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $user = $this->getUser();
        if ($user == null || $user->getRole() != 1) {
            return $this->redirectToRoute('app_competition');
        }

        $match = $em->getRepository(Matchs::class)->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $match->setForfaitEquipeB(1);
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.forfeit_error_b'));
            return $this->redirectToRoute('app_default');
        }
        return $this->redirectToRoute('app_matchs', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{id}/terminer', name: 'app_match_terminer', methods: ['POST'])]
    public function terminerMatch(int $id, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $match = $em->getRepository(Matchs::class)->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $match->setStatusMatchId(3);
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.finish_error'));
            return $this->redirectToRoute('app_default');
        }
        return $this->redirectToRoute('app_matchs', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{id}/supprimer', name: 'app_match_supprimer', methods: ['POST'])]
    public function supprimerMatch(int $id, EntityManagerInterface $em, TranslatorInterface $translator): Response
    {
        $match = $em->getRepository(Matchs::class)->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $match->setStatusMatchId(2);
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.delete_error'));
            return $this->redirectToRoute('app_default');
        }
        return $this->redirectToRoute('app_matchs', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{competitionId}/horaire/generer', name: 'app_horaire_generer', methods: ['POST'])]
    public function genererHoraire(
        int $competitionId,
        Request $request,
        EntityManagerInterface $em,
        MatchsRepository $matchsRepository,
        CompetitionRepository $competitionRepository
    ): Response {
        $matchs = $matchsRepository->trouveEquipesParCompetition($competitionId);
        $competition = $competitionRepository->find($competitionId);
        $nbTerrains = $competition ? $competition->getNbTerrain() : 1;

        $heureDebut = $request->request->get('heureDebut');
        $heureFin = $request->request->get('heureFin');
        $dureeSaisie = (int) $request->request->get('duree');
        $duree = $dureeSaisie + 10;

        if (!$heureDebut || !$heureFin || $duree <= 0) {
            return $this->redirectToRoute('app_match_horaire', ['competitionId' => $competitionId]);
        }

        $dateJour = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $finLimite = \DateTime::createFromFormat('Y-m-d H:i:s', $dateJour . ' ' . $heureFin . ':00');
        $disponibiliteTerrains = [];
        for ($t = 1; $t <= $nbTerrains; $t++) {
            $disponibiliteTerrains[$t] = \DateTime::createFromFormat('Y-m-d H:i:s', $dateJour . ' ' . $heureDebut . ':00');
        }

        foreach ($matchs as &$m) {
            if ($m['statusA'] == 1 && $m['statusB'] == 1) {
                $numTerrain = (int) $m['terrain'];
                if (!isset($disponibiliteTerrains[$numTerrain])) {
                    $numTerrain = 1;
                }
                $horairePourCeMatch = clone $disponibiliteTerrains[$numTerrain];
                if ($horairePourCeMatch > $finLimite) {
                    $m['horaireGenere'] = null;
                    continue;
                }
                $m['horaireGenere'] = $horairePourCeMatch;
                $disponibiliteTerrains[$numTerrain]->modify("+{$duree} minutes");
            } else {
                $m['horaireGenere'] = null;
            }
        }

        return $this->render('matchs/horaire.html.twig', [
            'matchs' => $matchs,
            'competitionId' => $competitionId,
            'horaireGenere' => true,
        ]);
    }

    #[Route('/matchs/{competitionId}/horaire', name: 'app_match_horaire', methods: ['GET'])]
    public function horaires(
        int $competitionId,
        MatchsRepository $rep
    ): Response {
        $matchs = $rep->trouveEquipesParCompetition($competitionId);

        return $this->render('matchs/horaire.html.twig', [
            'matchs' => $matchs,
            'competitionId' => $competitionId,
            'horaireGenere' => false,
        ]);
    }

    #[Route('/matchs/{id}/horaire/maj', name: 'app_horaire_maj', methods: ['POST'])]
    public function majHoraire(int $id, Request $request, EntityManagerInterface $em, MatchsRepository $matchsRepository, TranslatorInterface $translator): Response
    {
        $match = $matchsRepository->find($id);
        if (!$match) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $nouvelHoraire = $request->request->get('horaire');
        if ($nouvelHoraire) {
            try {
                $date = new \DateTime($nouvelHoraire);
                $match->setHoraire($date);
                $em->flush();
            } catch (\Exception $e) {
                $this->addFlash('danger', $translator->trans('matchs_list.flash.schedule_conflict'));
            }
        }
        return $this->redirectToRoute('app_matchs', ['competitionId' => $match->getCompetitionId()]);
    }

    #[Route('/matchs/{competitionId}/horaire/sauvegarder', name: 'app_horaire_sauvegarder', methods: ['POST'])]
    public function sauvegarderHoraireGenere(int $competitionId, Request $request, EntityManagerInterface $em, MatchsRepository $matchsRepository, TranslatorInterface $translator): Response
    {
        $matchs = $matchsRepository->trouveEquipesParCompetition($competitionId);
        foreach ($matchs as $m) {
            $horaireStr = $request->request->get('horaire_' . $m['id']);
            if ($horaireStr) {
                $matchEntity = $em->getRepository(Matchs::class)->find($m['id']);
                if ($matchEntity) {
                    $matchEntity->setHoraire(new \DateTime($horaireStr));
                }
            }
        }
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.schedule_duplicate_error'));
        }
        return $this->redirectToRoute('app_matchs', ['competitionId' => $competitionId]);
    }

    #[Route('/matchs/{competitionId}/parametres', name: 'app_matchs_parametres')]
    public function parametresBracket(
        int $competitionId,
        CompetitionRepository $competitionRepository,
        EquipeRepository $equipeRepository,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_competition');
        } elseif ($user->getRole() != 1) {
            return $this->redirectToRoute('app_competition');
        }

        $competitionRepo = $competitionRepository->trouveUnParId($competitionId);
        $petiteFinale = $competitionRepo->isPetiteFinale();
        $nbEquipes = count($equipeRepository->findBy(['competitionId' => $competitionId]));
        $nbEquipesMaxBracket = $competitionRepo->getNbEquipesMaxBracket();
        try {
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.params_update_error'));
        }

        return $this->render('matchs/parametres.html.twig', [
            'competition' => $competitionRepo,
            'nbEquipes' => $nbEquipes,
            'nbEquipesMaxBracket' => $nbEquipesMaxBracket,
            'petiteFinale' => $petiteFinale
        ]);
    }

    #[Route('/competition/{competitionId}/miseAJourBracket', name: 'app_competition_mise_a_jour_bracket', methods: ['POST'])]
    public function miseAJourBracket(int $competitionId, Request $request, EntityManagerInterface $em, TranslatorInterface $translator)
    {
        $competition = $em->getRepository(Competition::class)->find($competitionId);
        if (!$competition) {
            throw $this->createNotFoundException($translator->trans('matchs_list.flash.not_found'));
        }

        $nbEquipesMax = (int) $request->request->get('nbEquipesMax', 0);
        $competition->setNbEquipesMaxBracket($nbEquipesMax);
        $em->flush();

        $this->addFlash('success', $translator->trans('matchs_list.flash.bracket_format_updated'));
        return $this->redirectToRoute('app_matchs_parametres', ['competitionId' => $competitionId]);
    }

    private function genererArbre(
        Competition $competition,
        array $classement,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): void {
        $statutsAcceptees = [1];
        $equipesClassees = [];
        foreach ($classement as $nomEquipe => $data) {
            $equipe = $em->getRepository(Equipe::class)->findOneBy([
                'nom' => $nomEquipe,
                'competitionId' => $competition->getId()
            ]);

            if ($equipe && in_array($equipe->getSeqId(), $statutsAcceptees)) {
                $equipesClassees[] = $equipe->getId();
            }
        }

        $nbEquipes = count($equipesClassees);
        $nbBracket = $competition->getNbEquipesMaxBracket();

        if ($nbEquipes < $nbBracket || $nbBracket == 0) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.bracket_gen_impossible', [
                '%teams%' => $nbEquipes,
                '%bracket%' => $nbBracket
            ]));
            return;
        }

        $genererTour = function (array $equipes, string $type) {
            $res = [];
            $nb = count($equipes);
            for ($i = 0; $i < $nb / 2; $i++) {
                $res[] = ['A' => $equipes[$i], 'B' => $equipes[$nb - 1 - $i], 'type' => $type];
            }
            return $res;
        };

        $matchs = [];
        $currentEquipes = $equipesClassees;
        $tourTypes = match ($nbBracket) {
            4 => ['DEMI', 'FINALE'],
            8 => ['QUART', 'DEMI', 'FINALE'],
            16 => ['HUITIEME', 'QUART', 'DEMI', 'FINALE'],
            32 => ['SEIZIEME', 'HUITIEME', 'QUART', 'DEMI', 'FINALE'],
            default => [],
        };

        if (empty($tourTypes)) {
            $this->addFlash('danger', $translator->trans('matchs_list.flash.bracket_not_supported', ['%bracket%' => $nbBracket]));
            return;
        }

        foreach ($tourTypes as $type) {
            $matchsTour = $genererTour($currentEquipes, $type);
            $matchs = array_merge($matchs, $matchsTour);
            $currentEquipes = [];
            foreach ($matchsTour as $m) {
                $currentEquipes[] = $m['A'];
            }
            if ($type === 'DEMI' && $competition->isPetiteFinale()) {
                $petiteFinaleMatch = [
                    'A' => $matchsTour[0]['B'],
                    'B' => $matchsTour[1]['B'],
                    'type' => 'PETITE'
                ];
                $matchs[] = $petiteFinaleMatch;
            }
        }
        $anciensMatchs = $em->getRepository(Matchs::class)
            ->findBy(['competitionId' => $competition->getId()]);
        foreach ($anciensMatchs as $match) {
            $em->remove($match);
        }
        $em->flush();
        foreach ($matchs as $m) {
            if (!isset($m['A']) || !isset($m['B'])) {
                continue;
            }

            $match = new Matchs();
            $match->setCompetitionId($competition->getId());
            $match->setEquipeAId($m['A']);
            $match->setEquipeBId($m['B']);
            $match->setScore('0-0');
            $match->setStatusMatchId(1);
            $match->setCommentaire($m['type']);
            $match->setForfaitEquipeA(0);
            $match->setForfaitEquipeB(0);
            $em->persist($match);
        }
        $competition->setArbreGenere(true);
        $em->flush();

        $this->addFlash('success', $translator->trans('matchs_list.flash.bracket_success'));
    }

    #[Route('/matchs/{id}/export', name: 'app_matchs_export', methods: ['GET'])]
    public function exportICAL(int $id, MatchsRepository $rep, EntityManagerInterface $em)
    {
        $fichier = 'monfichier.ics';
        $f = fopen($fichier, 'w+');
        $matchs = $rep->trouveEquipesParCompetition($id);
        $equipes = $em->getRepository(Equipe::class)
            ->findBy(['competitionId' => $id]);
        $ics = "BEGIN:VCALENDAR\n";
        $ics .= "VERSION:2.0\n";
        $ics .= "PRODID:-//hacksw/handcal//NONSGML v1.0//EN\n";

        $ics .= "X-WR-TIMEZONE:Europe/Paris\n";
        foreach ($matchs as $match) {
            $date_debut = $match["horaire"];
            if (isset($date_debut)) {
                $date_fin = clone $date_debut;
                $date_fin->modify('+60 minutes');
                $dtStart = $date_debut->format('Ymd\THis');
                $dtEnd = $date_fin->format('Ymd\THis');
                $objet = $match["equipeA"] . " VS " . $match["equipeB"];
                $lieu = "IUT";
                $details = $match["equipeA"] . " VS " . $match["equipeB"];

                //Evenèment au format ICS
                $ics .= "BEGIN:VEVENT\n";
                $ics .= "DTSTART:" . $dtStart . "\n"; //date(DATE_ATOM,$date_debut).date('Ymd',$date_debut)."T".date('His',$date_debut)
                $ics .= "DTEND:" . $dtEnd . "\n"; //date(DATE_ATOM,$date_fin) date('Ymd',$date_fin)."T".date('His',$date_fin).
                $ics .= "SUMMARY:" . $objet . "\n";
                $ics .= "LOCATION:" . $lieu . "\n";
                $ics .= "DESCRIPTION:" . $details . "\n";
                $ics .= "END:VEVENT\n";
            }
        }
        $ics .= "END:VCALENDAR\n";
        fputs($f, $ics);
        fclose($f);
        //Création du fichier
        $response = new Response($ics);
        $response->headers->set('Content-Type', 'text/calendar');
        $response->headers->set('Content-Disposition', 'attachment; filename="calendrier_matchs.ics"');
        return $response;
    }

    #[Route('/competition/{competitionId}/classement', name: 'app_competition_classement', methods: ['POST', 'GET'])]
    public function classementCompetition(int $competitionId, MatchsRepository $rep, CompetitionRepository $competitionRepository): Response
    {
        $matchs = $rep->trouveEquipesParCompetition($competitionId);
        $classement = [];
        foreach ($matchs as $m) {
            if ($m['statusA'] != 1 || $m['statusB'] != 1) {
                continue;
            }
            if ($m['statusMatchId'] != 3) {
                continue;
            }

            if (!isset($classement[$m['equipeA']])) {
                $classement[$m['equipeA']] = [
                    'points' => 0,
                    'matchs' => 0,
                    'bp' => 0,
                    'bc' => 0,
                    'diff' => 0,
                    'dateCreation' => $m['dateA']
                ];
            }
            if (!isset($classement[$m['equipeB']])) {
                $classement[$m['equipeB']] = [
                    'points' => 0,
                    'matchs' => 0,
                    'bp' => 0,
                    'bc' => 0,
                    'diff' => 0,
                    'dateCreation' => $m['dateB']
                ];
            }

            $pointsA = 0;
            $pointsB = 0;
            if ($m['forfaitEquipeA'] == 1 && $m['forfaitEquipeB'] == 0) {
                $pointsA = -30;
                $classement[$m['equipeB']]['matchs']--;
            } elseif ($m['forfaitEquipeB'] == 1 && $m['forfaitEquipeA'] == 0) {
                $pointsB = -30;
                $classement[$m['equipeA']]['matchs']--;
            } elseif ($m['forfaitEquipeA'] == 1 && $m['forfaitEquipeB'] == 1) {
                $pointsA = -30;
                $pointsB = -30;
            } else {
                $scoreA = $m['scoreA'];
                $scoreB = $m['scoreB'];

                $classement[$m['equipeA']]['bp'] += $scoreA;
                $classement[$m['equipeA']]['bc'] += $scoreB;
                $classement[$m['equipeB']]['bp'] += $scoreB;
                $classement[$m['equipeB']]['bc'] += $scoreA;

                if ($scoreA > $scoreB) {
                    $pointsA = 100;
                    $pointsB = 0;
                } elseif ($scoreA < $scoreB) {
                    $pointsA = 0;
                    $pointsB = 100;
                } else {
                    $pointsA = 30;
                    $pointsB = 30;
                }
            }

            $classement[$m['equipeA']]['points'] += $pointsA;
            $classement[$m['equipeA']]['matchs']++;
            $classement[$m['equipeB']]['points'] += $pointsB;
            $classement[$m['equipeB']]['matchs']++;
        }

        foreach ($classement as &$data) {
            $data['diff'] = $data['bp'] - $data['bc'];
            $data['moyenne'] = $data['matchs'] > 0 ? round($data['points'] / $data['matchs'], 2) : 0;
        }

        uasort($classement, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $a['points'] > $b['points'] ? -1 : 1;
            }
            if ($a['diff'] !== $b['diff']) {
                return $a['diff'] > $b['diff'] ? -1 : 1;
            }
            if ($a['bp'] !== $b['bp']) {
                return $a['bp'] > $b['bp'] ? -1 : 1;
            }
            if ($a['dateCreation'] !== $b['dateCreation']) {
                return $a['dateCreation'] < $b['dateCreation'] ? -1 : 1;
            }
            return 0;
        });

        $competition = $competitionRepository->trouveUnParId($competitionId);

        return $this->render('matchs/classement.html.twig', [
            'competitionId' => $competitionId,
            'classement' => $classement,
            'competition' => $competition,
        ]);
    }

    #[Route('/matchs/{id}/projection', name: 'app_matchs_projection', methods: ['GET'])]
    public function projection(int $id, MatchsRepository $rep): Response
    {
        $tousLesMatchs = $rep->trouveEquipesParCompetition($id);
        $maintenant = new DateTime();
        $maintenant = $maintenant->modify('+60 minutes');
        $matchsPasses = [];
        $matchsEnCours = [];
        $matchsFuturs = [];
        foreach ($tousLesMatchs as $match) {
            if (!isset($match['horaire']) || !$match['horaire'] instanceof \DateTimeInterface) {
                continue;
            }

            $debut = $match['horaire'];
            $fin = (clone $debut)->modify('+60 minutes');

            if ($fin < $maintenant) {
                $matchsPasses[] = $match;
            } elseif ($debut > $maintenant) {
                $matchsFuturs[] = $match;
            } else {
                $matchsEnCours[] = $match;
            }
        }
        usort($matchsPasses, fn($a, $b) => $b['horaire'] <=> $a['horaire']);
        usort($matchsFuturs, fn($a, $b) => $a['horaire'] <=> $b['horaire']);

        return $this->render('projeter/projeter.html.twig', [
            'matchsPasses'  => array_slice($matchsPasses, 0, 2),
            'matchsEnCours' => $matchsEnCours,
            'matchsFuturs'  => array_slice($matchsFuturs, 0, 2),
            'competitionId' => $id,
            'matchs'        => $tousLesMatchs
        ]);
    }


    #[Route('/matchs/{id}/exportJson', name: 'app_matchs_export_json', methods: ['GET'])]
    public function exportJsaon(int $id, MatchsRepository $rep, EntityManagerInterface $em, CompetitionRepository $comp)
    {
        $fichier = 'exportMatch.json';
        $f = fopen($fichier, 'w+');
        $matchs = $rep->trouveEquipesParCompetition($id);
        $competition = $comp->findOneById($id);
        $json = "{";
        $json .= "\"NomCompetition\" : {\"" .  $competition->getNom() . "\":";
        $json .= "[";
        foreach ($matchs as $match) {
            $date_debut = $match["horaire"];
            if (isset($date_debut)) {
                 $json .= "{";
                $date_fin = clone $date_debut;
                $date_fin->modify('+60 minutes');
                $dtStart = $date_debut->format('d/m/Y à H\hi');
                $dtEnd = $date_fin->format('d/m/Y à H\hi');
                $objet = $match["equipeA"] . " VS " . $match["equipeB"];
                $lieu = $competition->getLieu();


                $json .= "\"Equipes\" :\"" . $objet . "\",";
                $json .= "\"DebutMatch\" : \"" . $dtStart . "\","; //date(DATE_ATOM,$date_debut).date('Ymd',$date_debut)."T".date('His',$date_debut)
                $json .= "\"FinMatch\" : \"" . $dtEnd . "\","; //date(DATE_ATOM,$date_fin) date('Ymd',$date_fin)."T".date('His',$date_fin).

                $json .= "\"Lieu\" :\"" . $lieu . "\"";
                $json .= "},";
            }
        }
        $json = substr($json, 0, -1);
        $json .= "]";
        $json .= "}}";
        fputs($f, $json);
        fclose($f);
        //Création du fichier
        $response = new Response($json);
        $response->headers->set('Content-Type', 'application/json');
        $response->headers->set('Content-Disposition', 'attachment; filename="exportMatch.json"');
        return $response;
    }
}
