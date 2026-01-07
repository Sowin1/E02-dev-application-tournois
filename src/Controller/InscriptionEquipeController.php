<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Form\InscriptionEquipeFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\Equipe;

final class InscriptionEquipeController extends AbstractController
{
    #[Route('/inscription/equipe', name: 'app_inscription_equipe')]
    public function inscrire(Request $requete, EntityManagerInterface $entityManager, Security $security): Response
    {
        $user = $security->getUser(); // utilisateur connecté
        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour inscrire une équipe.');
        }

        $equipe = new Equipe();
        $formulaire = $this->createForm(InscriptionEquipeFormType::class, $equipe);
        $formulaire->handleRequest($requete);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $user = $this->getUser();
            if ($user) {
                $equipe->setMail($user->getEmail());
            } else {
                throw new \LogicException('Utilisateur non connecté.');
            }
            if (null === $equipe->getCompetition()) {
                $equipe->setCompetition('Aucune'); // ou '' si tu préfères
            }


            $equipe->setDate(new \DateTimeImmutable());

            $entityManager->persist($equipe);
            $entityManager->flush();

            return $this->redirectToRoute('app_default');
        }

        return $this->render('inscription_equipe/index.html.twig', [
        'FormulaireInscriptionEquipe' => $formulaire,
        ]);
    }
}
