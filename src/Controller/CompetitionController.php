<?php

namespace App\Controller;

use App\Entity\Competition;
use App\Entity\TCOMPETITIONCPT;
use App\Repository\CompetitionRepository;
use App\Repository\TCOMPETITIONCPTRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CompetitionController extends AbstractController
{
    #[Route('/competition', name: 'app_competition')]
    public function index(TCOMPETITIONCPTRepository $competitionRepository): Response
    {
        return $this->render('competition/index.html.twig', [
            'competitions' => $competitionRepository->getAll(),
        ]);
    }
}
