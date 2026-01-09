<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ListeUtilisateursController extends AbstractController
{
    #[Route('/utilisateurs', name: 'app_liste_utilisateurs')]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('liste_utilisateurs/index.html.twig', [
            'utilisateurs' => $userRepository->findAllUsersOnly(),
        ]);
    }
}
