<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InscriptionEquipeController extends AbstractController
{
    #[Route('/inscription/equipe', name: 'app_inscription_equipe')]
    public function index(): Response
    {
        return $this->render('inscription_equipe/index.html.twig', [
            'controller_name' => 'InscriptionEquipeController',
        ]);
    }
}
