<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

final class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'app_profil')]
    public function index(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $success = false;
        $error = null;

        if ($request->isMethod('POST')) {
            $motDePasseActuel = $request->request->get('mot_de_passe_actuel');
            $nouveauMotDePasse = $request->request->get('nouveau_mot_de_passe');

            if ($passwordHasher->isPasswordValid($this->getUser(), $motDePasseActuel)) {
                $this->getUser()->setMotDePasse(
                    $passwordHasher->hashPassword($this->getUser(), $nouveauMotDePasse)
                );

                $entityManager->flush();
                $success = true;
            } else {
                $error = 'Mot de passe actuel incorrect';
            }
        }

        return $this->render('profil/index.html.twig', [
            'success' => $success,
            'error' => $error,
        ]);
    }
}