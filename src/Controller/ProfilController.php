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

        $succesMdp = false;
        $erreurMdp = null;
        $succesEmail = false;
        $erreurEmail = null;

        if ($request->isMethod('POST')) {
            $formType = $request->request->get('form_type');

            if ($formType === 'motdepasse') {
                $motDePasseActuel = $request->request->get('mot_de_passe_actuel');
                $nouveauMotDePasse = $request->request->get('nouveau_mot_de_passe');

                if ($passwordHasher->isPasswordValid($this->getUser(), $motDePasseActuel)) {
                    $this->getUser()->setMotDePasse(
                        $passwordHasher->hashPassword($this->getUser(), $nouveauMotDePasse)
                    );
                    try {
                        $entityManager->flush();
                    } catch (\Exception $e) {
                        $this->addFlash('danger', "Une erreur est survenue");
                        return $this->redirectToRoute(('app_default'));
                    }
                    $successPassword = true;
                } else {
                    $errorPassword = 'Mot de passe actuel incorrect';
                }
            } elseif ($formType === 'email') {
                $nouvelEmail = $request->request->get('nouvel_email');
                if (filter_var($nouvelEmail, FILTER_VALIDATE_EMAIL)) {
                    $this->getUser()->setEmail($nouvelEmail);
                    try {
                        $entityManager->flush();
                    } catch (\Exception $e) {
                        $this->addFlash('danger', "Une erreur est survenue");
                        return $this->redirectToRoute(('app_default'));
                    }
                    $successEmail = true;
                } else {
                    $errorEmail = 'Email invalide';
                }
            } else {
            }
        }

        return $this->render('profil/index.html.twig', [
        'succesMdp' => $succesMdp,
        'erreurMdp' => $erreurMdp,
        'succesEmail' => $succesEmail,
        'erreurEmail' => $erreurEmail,
        ]);
    }
}
