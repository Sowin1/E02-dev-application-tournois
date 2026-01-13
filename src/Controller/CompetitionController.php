<?php

namespace App\Controller;

use App\Entity\Competition;
use App\Entity\Equipe;
use App\Entity\TCOMPETITIONCPT;
use App\Entity\User;
use App\Repository\CompetitionRepository;
use App\Repository\EquipeRepository;
use App\Repository\TCOMPETITIONCPTRepository;
use PharIo\Manifest\Email;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;

final class CompetitionController extends AbstractController
{
    #[Route('/competition', name: 'app_competition')]
    public function index(
        Request $request,
        TCOMPETITIONCPTRepository $competitionRepository,
        EquipeRepository $equipeRepository
    ): Response {
        $q = trim($request->query->get('q', ''));
        $field = $request->query->get('field', 'all');

        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $total = $competitionRepository->countCompetitionsByName($q);
        $pages = (int) ceil($total / $limit);

        if ($pages > 0 && $page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $limit;
        }

        $competitions = $competitionRepository->findCompetitionsByName($q, $limit, $offset);

        $equipes = $equipeRepository->getAll();

        foreach ($equipes as $equipe) {
            $membres = json_decode($equipe->getMembres(), true);
            $equipe->membresArray = $membres ?? [];
        }

        return $this->render('competition/index.html.twig', [
            'competitions' => $competitions,
            'equipes' => $equipeRepository->getAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
            'field' => $field,
        ]);
    }

    #[Route('/competition/{id}/edit', name: 'app_competition_edit')]
    public function edit(int $id, TCOMPETITIONCPTRepository $repo)
    {
        $competition = $repo->findOneById($id);

        if (!$competition) {
            throw $this->createNotFoundException('Compétition introuvable');
        }

        return $this->render('competition/edit.html.twig', [
            'competition' => $competition,
        ]);
    }
    #[Route('/competition/{id}/update', name: 'app_competition_update', methods: ['POST'])]
    public function update(
        int $id,
        Request $request,
        TCOMPETITIONCPTRepository $competitionRepository,
        EntityManagerInterface $em
    ): Response {
        $competition = $competitionRepository->findOneById($id);

        if (!$competition) {
            throw $this->createNotFoundException('Compétition introuvable');
        }

        $competition->setNom($request->request->get('nom'));
        $competition->setDescription($request->request->get('description'));
        $competition->setLieu($request->request->get('lieu'));

        try {
            $competition->setDateDebut(
                new \DateTime($request->request->get('dateDebut'))
            );
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('Format de date invalide');
        }

        try {
                $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', "Impossible de s'enregister : le nom de compétition est deja utilisé ou les dates ne sont pas correctes");
            return $this->redirectToRoute(('app_default'));
        }

        return $this->redirectToRoute('app_competition');
    }

    #[Route('/competition/nouvelle', name: 'app_competition_nouvelle', methods: ['GET'])]
    public function viewNouvelle(): Response
    {
        return $this->render('competition/nouvelle.html.twig');
    }
    #[Route('/competition/create', name: 'app_competition_enregistrerCompetition', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $user = $this->getUser();
        $nom = $request->request->get('nom');
        $description = $request->request->get('description');
        $lieu = $request->request->get('lieu');
        $dateDebut = $request->request->get('dateDebut');
        $dateFin = $request->request->get('dateFin');

        if (!$nom || !$description || !$lieu || !$dateDebut || !$dateFin) {
            throw new \InvalidArgumentException('Tous les champs sont obligatoires.');
        }
        $id = $user->getId();
        $competition = new TCOMPETITIONCPT();
        $competition->setNom($nom);
        $competition->setDescription($description);
        $competition->setLieu($lieu);
        $competition->setDateDebut(new \DateTime($dateDebut));
        $competition->setDateFin(new \DateTime($dateFin));
        $competition->setUTLId($id);

        $em->persist($competition);
        try {
                $em->flush();
        } catch (\Exception $e) {
            $this->addFlash('danger', "Impossible de s'enregister : le nom de compétition est deja utilisé ou les dates ne sont pas correctes");
            return $this->redirectToRoute(('app_default'));
        }
        $date_debut = "2026-01-13 10:36:51";
            [$anneDeb, $moisDeb,$jourEtAutreDeb] = explode('-', string: $date_debut);
            [$jourDeb,$tempsDeb] = explode(" ",$jourEtAutreDeb);
            [$heureDeb,$minutesDeb,$secondesDeb] = explode(":",$tempsDeb);
            $date_fin = "2026-01-13 20:36:51";
            [$anneFin, $moisFin,$jourEtAutreFin] = explode('-', string: $date_fin);
            [$jourFin,$tempsFin] = explode(" ",$jourEtAutreFin);
            [$heureFin,$minutesFin,$secondesFin] = explode(":",$tempsFin);
            $objet = "Apprendre le PHP";
            $lieu = "Maison";
            $details = "Chapitre 2: connexion à une base de données";

            //Evenèment au format ICS
            $ics = "BEGIN:VCALENDAR\n";
            $ics .= "VERSION:2.0\n";
            $ics .= "PRODID:-//hacksw/handcal//NONSGML v1.0//EN\n";
            $ics .= "BEGIN:VEVENT\n";
            $ics .= "X-WR-TIMEZONE:Europe/Paris\n";
            $ics .= "DTSTART:". date(DATE_ATOM, mktime($heureDeb, $minutesDeb, $secondesDeb, $moisDeb, $jourDeb, $anneDeb))."\n";//date(DATE_ATOM,$date_debut).date('Ymd',$date_debut)."T".date('His',$date_debut)
            $ics .= "DTEND:".date(DATE_ATOM, mktime($heureFin, $minutesFin, $secondesFin, $moisFin, $jourFin, $anneFin))."\n";//date(DATE_ATOM,$date_fin) date('Ymd',$date_fin)."T".date('His',$date_fin).
            $ics .= "SUMMARY:".$objet."\n";
            $ics .= "LOCATION:".$lieu."\n";
            $ics .= "DESCRIPTION:".$details."\n";
            $ics .= "END:VEVENT\n";
            $ics .= "END:VCALENDAR\n";

            //Création du fichier
            $fichier = 'monfichier.ics';
            $f = fopen($fichier, 'w+');
            fputs($f, $ics);
        return $this->redirectToRoute('app_competition');
    }
    #[Route('/competition/delete/{id}', name: 'app_competition_supprimer')]
    public function delete(
        int $id,
        TCOMPETITIONCPTRepository $competitionRepository,
        EntityManagerInterface $em
    ): Response {

        $competition = $competitionRepository->find($id);
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_competition');
        } elseif ($user->getId() != 1) {
            return $this->redirectToRoute('app_competition');
        }

        if (!$competition) {
            throw $this->createNotFoundException('Compétition introuvable');
        }

        $em->remove($competition);
        $em->flush();

        return $this->redirectToRoute('app_competition');
    }
    #[Route('/competition/{id}/gerer', name: 'app_competition_gerer_inscription')]
    public function versGestionInscription(int $id, TCOMPETITIONCPTRepository $competitionRepository)
    {
        return $this->render('inscription_equipe/gestionInscr.html.twig', [
            'equipes' => $competitionRepository->findCompetionInscription($id)
        ]);
    }

    #[Route('/competition/enregistrerEquipe', name: 'app_competition_enregistrer_statut_inscription_equipe')]
    public function updateEquipeStatus(Request $request, EntityManagerInterface $entityManager): Response
    {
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

        $entityManager->flush();

        return $this->redirectToRoute('app_competition');
    }
    #[Route('/mesCompetitions', name: 'app_competition_organisateur_competition')]
    public function getMesCompetitions(
        Request $request,
        TCOMPETITIONCPTRepository $competitionRepository,
        EquipeRepository $equipeRepository
    ): Response {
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

        $total = $competitionRepository->countCompetitionsByNameByOrga($q, $id);
        $pages = (int) ceil($total / $limit);

        if ($pages > 0 && $page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $limit;
        }

        $competitions = $competitionRepository->findCompetitionsByNameByCreateur($q, $limit, $offset, $id);

        $equipes = $equipeRepository->getAll();

        foreach ($equipes as $equipe) {
            $membres = json_decode($equipe->getMembres(), true);
            $equipe->membresArray = $membres ?? [];
        }

        return $this->render('competition/mesCompetitions.html.twig', [
            'competitions' => $competitions,
            'equipes' => $equipeRepository->getAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
            'field' => $field,
        ]);
    }
}
