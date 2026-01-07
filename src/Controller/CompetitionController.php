<?php

namespace App\Controller;

use App\Entity\Competition;
use App\Entity\TCOMPETITIONCPT;
use App\Repository\CompetitionRepository;
use App\Repository\TCOMPETITIONCPTRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;

final class CompetitionController extends AbstractController
{
    #[Route('/competition', name: 'app_competition')]
    public function index(TCOMPETITIONCPTRepository $competitionRepository): Response
    {
        return $this->render('competition/index.html.twig', [
            'competitions' => $competitionRepository->getAll(),
        ]);
    }
    #[Route('/editcompetition', name: 'app_competition_edit')]
    public function edit(Request $request, TCOMPETITIONCPTRepository $competitionRepository): Response
    {
        $nom = $request->query->get('nom');

        if (!$nom) {
            throw $this->createNotFoundException('Nom manquant');
        }

        $competition = $competitionRepository->findOneBy([
            'CPT_Nom' => $nom,
        ]);

        if (!$competition) {
            throw $this->createNotFoundException('Compétition introuvable');
        }

        return $this->render('competition/edit.html.twig', [
            'competition' => $competition,
        ]);
    }
    #[Route('/competition/update', name: 'app_competition_sauvegarderModif', methods: ['POST'])]
    public function update(
        Request $request,
        TCOMPETITIONCPTRepository $competitionRepository,
        EntityManagerInterface $em
    ): Response {
        $nom = $request->request->get('nom');
        $description = $request->request->get('description');
        $lieu = $request->request->get('lieu');
        $dateDebut = $request->request->get('dateDebut');
        $competition = $competitionRepository->findOneBy([
        'CPT_Nom' => $nom,
        ]);
        if (!$competition) {
            throw $this->createNotFoundException('Compétition introuvable');
        }
        $competition->setCPTNom($nom);
        $competition->setCPTDescription($description);
        $competition->setCPTLieu($lieu);
        $competition->setCPTDateDebut(new \DateTime($dateDebut));
        try {
            $competition->setCPTDateDebut(new \DateTime($dateDebut));
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('Format de date invalide');
        }
        $em->flush();
        return $this->redirectToRoute('app_competition');
    }

    #[Route('/nouvelleCompetition', name: 'app_competition_nouvelle')]
    public function viewNouvelle(): Response{
        return $this->render('competition/nouvelle.html.twig', [
        ]);
    }
    #[Route('/nouvelleCompetition', name: 'app_competition_enregistrerCompetition')]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        var_dump("poulet");
        $nom = $request->request->get('nom');
        $description = $request->request->get('description');
        $lieu = $request->request->get('lieu');
        $dateDebut = $request->request->get('dateDebut');
        if (!$nom || !$description || !$lieu || !$dateDebut) {
            throw new \InvalidArgumentException('Tous les champs sont obligatoires.');
        }
        $competition = new TCOMPETITIONCPT();
        $competition->setCPTNom($nom);
        $competition->setCPTDescription($description);
        $competition->setCPTLieu($lieu);
        $competition->setCPTDateDebut(new \DateTime($dateDebut));
        $em->persist($competition);
        $em->flush();
        return $this->redirectToRoute('app_competition');
    }   
}