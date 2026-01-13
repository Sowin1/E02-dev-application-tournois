<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Form\InscriptionEquipeFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InscriptionEquipeController extends AbstractController
{
    #[Route('/inscription/{id}/equipe', name: 'app_inscription_equipe', methods: ['GET', 'POST'])]
    public function inscrire(Request $request, EntityManagerInterface $entityManager, $id): Response
    {
        $equipe = new Equipe();
        $formulaire = $this->createForm(InscriptionEquipeFormType::class, $equipe);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $user = $this->getUser();
            if (!$user) {
                throw new \LogicException('Vous devez être connecté.');
            }

            $jsonMembres = $formulaire->get('membres')->getData();

            // 2. Le convertir en tableau PHP
            $membresArray = json_decode($jsonMembres, true);

            // 3. Hydrater l'entité
            $equipe->setUserId($user->getId());
            $equipe->setCompetitionId((int) $id);
            $equipe->setSeqId(2);
            $equipe->setDateCreation(new \DateTimeImmutable());
            $equipe->setMembres($jsonMembres);

            $entityManager->persist($equipe);
            try {
                $entityManager->flush();
            } catch (\Exception $e) {
                $this->addFlash('danger', "Impossible de s'enregister : le nom de l'equipe est deja utilisé dans cette compétition");
                return $this->redirectToRoute(('app_default'));
            }


            $this->addFlash('success', 'Équipe inscrite avec succès !');
            return $this->redirectToRoute('app_inscription_equipe', ['id' => $id]);
        }

        return $this->render('inscription_equipe/index.html.twig', [
            'FormulaireInscriptionEquipe' => $formulaire->createView(),
        ]);
    }

    #[Route('/mesEquipes/{id}', name: 'app_utilisateur_equipe', methods: ['GET', 'POST'])]
    public function getMesEquipes(Request $request, EntityManagerInterface $entityManager, $id): Response
    {
        $equipes = $entityManager
            ->getRepository(Equipe::class)
            ->findByUserId($id);
        return $this->render('inscription_equipe/mesEquipes.html.twig', [
            'equipes' => $equipes
        ]);
    }

    #[Route('/equipe/{id}/modifier', name: 'app_equipe_modifier', methods: ['GET', 'POST'])]
    public function modifier(Request $request, EntityManagerInterface $entityManager, int $id): Response
    {
        $equipe = $entityManager->getRepository(Equipe::class)->find($id);

        if (!$equipe) {
            throw $this->createNotFoundException("Équipe introuvable");
        }

        $formulaire = $this->createForm(InscriptionEquipeFormType::class, $equipe);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $jsonMembres = $formulaire->get('membres')->getData();
            $equipe->setMembres($jsonMembres);

            try {
                $entityManager->flush();
            } catch (\Exception $e) {
                $this->addFlash('danger', "Impossible de modifier :le nom de l'equipe est deja utilisé dans cette compétition");
                return $this->redirectToRoute(('app_default'));
            }


            $this->addFlash('success', "Équipe modifiée avec succès !");
            return $this->redirectToRoute('app_utilisateur_equipe', ['id' => $equipe->getUserId()]);
        }

        return $this->render('inscription_equipe/modifier.html.twig', [
            'FormulaireInscriptionEquipe' => $formulaire->createView(),
        ]);
    }
}
