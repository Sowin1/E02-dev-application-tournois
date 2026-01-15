<?php

namespace App\Controller;

use App\Entity\Competition;
use App\Entity\Equipe;
use App\Repository\CompetitionRepository;
use App\Repository\EquipeRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class CompetitionControleur extends AbstractController
{
    #[Route('/competition', name: 'app_competition')]
    public function index(
        Request $request,
        CompetitionRepository $competitionRepository,
        EquipeRepository $equipeRepository
    ): Response {
        $q = trim($request->query->get('q', ''));
        $field = $request->query->get('field', 'all');
        $status = $request->query->get('status', 'all');
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $total = $competitionRepository->compteCompetitionParNom($q, $status);
        $pages = (int) ceil($total / $limit);

        if ($pages > 0 && $page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $limit;
        }

        $competitions = $competitionRepository->findCompetitionsByName($q, $status, $limit, $offset);
        foreach ($competitions as $competition) {
            $equipes = $equipeRepository->findBy(['competitionId' => $competition->getId()]);
            foreach ($equipes as $equipe) {
                $equipe->membresArray = json_decode($equipe->getMembres(), true) ?? [];
            }
            $competition->equipes = $equipes;
        }
        $equipesFiltrees = [];
        $etat = null;
        if ($field === 'equipe' && !empty($q)) {
            $equipesFiltrees = $equipeRepository->findEquipesByName($q);
            foreach ($equipesFiltrees as $equipe) {
                $equipe->membresArray = json_decode($equipe->getMembres(), true) ?? [];
            }
            $etat = 'recherche_equipe';
        }

        return $this->render('competition/index.html.twig', [
            'competitions' => $competitions,
            'equipes' => $equipesFiltrees,
            'etat' => $etat,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
            'field' => $field,
            'status' => $status,
        ]);
    }


    #[Route('/competitionAssociee/{equipeId}', name: 'app_competition_associee')]
    public function getCompetitionAssociee(
        int $equipeId,
        EntityManagerInterface $em,
        CompetitionRepository $competitionRepo,
        TranslatorInterface $translator
    ): Response {
        $equipe = $em->getRepository(Equipe::class)->find($equipeId);
        if (!$equipe) {
            throw $this->createNotFoundException($translator->trans('competition.error.team_not_found'));
        }

        $competitionId = $equipe->getCompetitionId();
        $competition = $competitionRepo->findOneById($competitionId);
        if (!$competition) {
            throw $this->createNotFoundException($translator->trans('competition.error.not_found'));
        }

        $equipes = $em->getRepository(Equipe::class)->findBy(['competitionId' => $competitionId]);
        foreach ($equipes as $eq) {
            $eq->membresArray = json_decode($eq->getMembres(), true) ?? [];
        }

        return $this->render('competition/index.html.twig', [
            'competitions' => [['competition' => $competition, 'equipes' => $equipes]],
            'total' => 1,
            'page' => 1,
            'pages' => 1,
            'q' => '',
            'field' => 'all',
            'status' => 'all'
        ]);
    }

    #[Route('/competition/creer', name: 'app_competition_creer_page', methods: ['GET'])]
    public function pageCreer(): Response
    {
        if (!$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_competition');
        }
        return $this->render('competition/creer.html.twig');
    }

    #[Route('/competition/sauvegarder', name: 'app_competition_sauvegarder', methods: ['POST'])]
    public function sauvegarder(
        Request $request,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        if (!$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_competition');
        }

        $competition = new Competition();
        $competition->setNom($request->request->get('nom'));
        $competition->setDescription($request->request->get('description'));
        $competition->setLieu($request->request->get('lieu'));
        $competition->setNbTerrain((int) $request->request->get('nb_terrains'));

        try {
            $competition->setDateDebut(new \DateTime($request->request->get('date_debut')));
            $competition->setDateFin(new \DateTime($request->request->get('date_fin')));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('competition.flash.error_status'));
            return $this->redirectToRoute('app_competition_creer_page');
        }

        $competition->setStatut(1);
        $competition->setNbEquipesMaxBracket(0);
        $competition->setArbreGenere(false);
        $competition->setPetiteFinale(false);

        try {
            $em->persist($competition);
            $em->flush();
            $this->addFlash('success', $translator->trans('competition.flash.created'));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('competition.flash.error_create'));
        }

        return $this->redirectToRoute('app_competition');
    }

    #[Route('/competition/{id}/modifier', name: 'app_competition_modifier', methods: ['GET'])]
    public function pageModifier(int $id, CompetitionRepository $repo, TranslatorInterface $translator): Response
    {
        if (!$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_competition');
        }

        $competition = $repo->find($id);
        if (!$competition) {
            throw $this->createNotFoundException($translator->trans('competition.error.not_found'));
        }

        return $this->render('competition/modifier.html.twig', ['competition' => $competition]);
    }

    #[Route('/competition/{id}/maj', name: 'app_competition_maj', methods: ['POST'])]
    public function maj(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        if (!$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_competition');
        }

        $competition = $em->getRepository(Competition::class)->find($id);
        if (!$competition) {
            throw $this->createNotFoundException($translator->trans('competition.error.not_found'));
        }

        $competition->setNom($request->request->get('nom'));
        $competition->setDescription($request->request->get('description'));
        $competition->setLieu($request->request->get('lieu'));
        $competition->setNbTerrain((int) $request->request->get('nb_terrains'));

        try {
            $competition->setDateDebut(new \DateTime($request->request->get('date_debut')));
            $competition->setDateFin(new \DateTime($request->request->get('date_fin')));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('competition.flash.error_status'));
            return $this->redirectToRoute('app_competition_modifier', ['id' => $id]);
        }

        try {
            $em->flush();
            $this->addFlash('success', $translator->trans('competition.flash.status_updated'));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('competition.flash.error_status'));
        }

        return $this->redirectToRoute('app_competition');
    }

    #[Route('/competition/{id}/supprimer', name: 'app_competition_supprimer', methods: ['POST'])]
    public function supprimer(
        int $id,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        if (!$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_competition');
        }

        $competition = $em->getRepository(Competition::class)->find($id);
        if (!$competition) {
            throw $this->createNotFoundException($translator->trans('competition.error.not_found'));
        }

        try {
            $em->remove($competition);
            $em->flush();
            $this->addFlash('success', $translator->trans('competition.flash.deleted'));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('competition.flash.error_delete'));
        }

        return $this->redirectToRoute('app_competition');
    }
    #[Route('/competition/{id}/gerer', name: 'app_competition_gerer_inscription')]
    public function versGestionInscription(int $id, CompetitionRepository $competitionRepository, Request $request): Response
    {
        $etat = $request->query->get('etat', 'all');

        $competition = $competitionRepository->find($id);

        $equipes = $competitionRepository->trouverCompetitionInscription($id);

        $equipesFiltrees = array_values(array_filter($equipes, function ($equipe) use ($etat) {
            $seq = $equipe['seqId'] ?? $equipe['SEQ_ID'] ?? null;

            return match ($etat) {
                'accepted' => (int) $seq === 1,
                'pending'  => $seq === null || (int) $seq === 2,
                'refused'  => (int) $seq === 3,
                default    => true,
            };
        }));

        return $this->render('inscription_equipe/gestionInscr.html.twig', [
            'competition' => $competition,
            'competitionId' => $id,
            'equipes' => $equipesFiltrees,
            'etat' => $etat,
        ]);
    }

    #[Route('/competition/{id}/valider-inscriptions', name: 'app_valider_inscriptions', methods: ['POST'])]
    public function validerInscriptions(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        EquipeRepository $equipeRepo,
        TranslatorInterface $translator
    ): Response {
        if (!$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_competition');
        }

        $statuts = $request->request->all('statut');
        foreach ($statuts as $equipeId => $nouveauStatut) {
            $equipe = $equipeRepo->find($equipeId);
            if ($equipe) {
                $equipe->setSeqId((int) $nouveauStatut);
            }
        }

        try {
            $em->flush();
            $this->addFlash('success', $translator->trans('registration_management.save_reminder'));
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans('flash.error'));
        }

        return $this->redirectToRoute('app_gestion_inscriptions', ['id' => $id]);
    }

    #[Route('/mesCompetitions', name: 'app_competition_organisateur_competition')]
    public function getMesCompetitions(Request $request, CompetitionRepository $competitionRepository, EquipeRepository $equipeRepository): Response
    {
        $q = trim($request->query->get('q', ''));
        $field = $request->query->get('field', 'all');
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_connexion');
        }
        $id = $user->getId();

        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $status = $request->query->get('status', 'all');

        $total = $competitionRepository->compteCompetitionParNomParOrga($q, $id, $status);
        $pages = (int) ceil($total / $limit);
        $etat = $request->query->get('etat', 'all');

        if ($pages > 0 && $page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $limit;
        }

        $competitions = $competitionRepository->findCompetitionsByNameByCreateur($q, $limit, $offset, $id, $status);

        $equipes = $equipeRepository->getAll();
        $equipesFiltrees = array_filter($equipes, function ($equipe) use ($etat) {
            $seq = $equipe->getSeqId();

            return match ($etat) {
                'accepted' => $seq === 1,
                'pending' => $seq === 2 || $seq === null,
                'refused' => $seq === 3,
                default => true,
            };
        });

        foreach ($equipesFiltrees as $equipe) {
            $membres = json_decode($equipe->getMembres(), true);
            $equipe->membresArray = $membres ?? [];
        }

        return $this->render('competition/mesCompetitions.html.twig', [
            'competitions' => $competitions,
            'equipes' => $equipesFiltrees,
            'etat' => $etat,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
            'field' => $field,
            'status' => $status,
        ]);
    }

    #[Route('/competition/nouvelle', name: 'app_competition_nouvelle', methods: ['GET'])]
    public function viewNouvelle(): Response
    {
        return $this->render('competition/nouvelle.html.twig');
    }
    #[Route('/competition/creer', name: 'app_competition_enregistrerCompetition', methods: ['POST'])]
    public function creer(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $user = $this->getUser();
        $nom = $request->request->get('nom');
        $description = $request->request->get('description');
        $lieu = $request->request->get('lieu');
        $dateDebut = $request->request->get('dateDebut');
        $dateFin = $request->request->get('dateFin');
        $nbTerrain = $request->request->get('nbTerrain');

        if (!$nom || !$description || !$lieu || !$dateDebut || !$dateFin || !$nbTerrain) {
            throw new \InvalidArgumentException('Tous les champs sont obligatoires.');
        }

        try {
            $id = $user->getId();
            $competition = new Competition();
            $competition->setNom($nom);
            $competition->setDescription($description);
            $competition->setLieu($lieu);
            $competition->setDateDebut(new \DateTime($dateDebut));
            $competition->setDateFin(new \DateTime($dateFin));
            $competition->setUTLId($id);
            $competition->setNbTerrain((int) $nbTerrain);

            $em->persist($competition);
            $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', 'Nom d\'équipe déjà pris ou date de début supérieure à celle de fin');
            return $this->redirectToRoute('app_competition_nouvelle');
        }
        return $this->redirectToRoute('app_competition');
    }

    #[Route('/competition/enregistrerEquipe', name: 'app_competition_enregistrer_statut_inscription_equipe')]
    public function updateEquipeStatus(
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator
    ): Response {
        $statuts = $request->request->all('statut');

        if (!is_array($statuts)) {
            throw new \Exception('Les données de statut sont incorrectes.');
        }

        foreach ($statuts as $idEquipe => $statut) {
            $statut = (int) $statut;

            $equipe = $entityManager->getRepository(Equipe::class)->find($idEquipe);

            if ($equipe) {
                $equipe->setSeqId($statut);
                $entityManager->persist($equipe);
            }
        }
        try {
            $entityManager->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', $translator->trans("competition.error.save_failed", [], "messages"));
            return $this->redirectToRoute(('app_default'));
        }

        return $this->redirectToRoute('app_competition');
    }
    #[Route('/mesCompetitions', name: 'app_competition_organisateur_competition')]
    public function getMesCompetitions(Request $request, CompetitionRepository $competitionRepository, EquipeRepository $equipeRepository): Response
    {
        $q = trim($request->query->get('q', ''));
        $field = $request->query->get('field', 'all');
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_connexion');
        }
        $id = $user->getId();

        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $status = $request->query->get('status', 'all');

        $total = $competitionRepository->compteCompetitionParNomParOrga($q, $id, $status);
        $pages = (int) ceil($total / $limit);
        $etat = $request->query->get('etat', 'all');

        if ($pages > 0 && $page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $limit;
        }

        $competitions = $competitionRepository->trouveCompetitionParNomParCreateur($q, $limit, $offset, $id, $status);

        $equipes = $equipeRepository->getAll();
        $equipesFiltrees = array_filter($equipes, function ($equipe) use ($etat) {
            $seq = $equipe->getSeqId();

            return match ($etat) {
                'accepted' => $seq === 1,
                'pending'  => $seq === 2 || $seq === null,
                'refused'  => $seq === 3,
                default    => true,
            };
        });

        foreach ($equipesFiltrees as $equipe) {
            $membres = json_decode($equipe->getMembres(), true);
            $equipe->membresArray = $membres ?? [];
        }

        return $this->render('competition/mesCompetitions.html.twig', [
            'competitions' => $competitions,
            'equipes' => $equipesFiltrees,
            'etat' => $etat,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
            'field' => $field,
            'status' => $status,
        ]);
    }

    #[Route('/competitionAssociee/{equipeId}', name: 'app_competition_associee')]
    public function getCompetitionAssociee(int $equipeId, EntityManagerInterface $em, CompetitionRepository $competitionRepo, EquipeRepository $equipeRepo): Response
    {
        $equipe = $em->getRepository(Equipe::class)->find($equipeId);
        if (!$equipe) {
            throw $this->createNotFoundException('Équipe introuvable');
        }

        $competitionId = $equipe->getCompetitionId();
        $competition = $competitionRepo->trouveUnParId($competitionId);
        if (!$competition) {
            throw $this->createNotFoundException('Compétition introuvable');
        }

        $equipes = $em->getRepository(Equipe::class)->findBy(['competitionId' => $competitionId]);

        foreach ($equipes as $eq) {
            $membres = json_decode($eq->getMembres(), true);
            $eq->membresArray = $membres ?? [];
        }

        return $this->render('competition/index.html.twig', [
            'competitions' => [$competition],
            'equipes' => $equipes,
            'total' => 1,
            'page' => 1,
            'pages' => 1,
            'q' => '',
            'field' => 'all',
            'mode_associee' => true,
        ]);
    }
}
