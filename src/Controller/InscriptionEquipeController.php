<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Form\InscriptionEquipeFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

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
                throw new \LogicException('Vous devez être connecté pour inscrire une équipe.');
            }
            $equipe->setUserId($user->getId());
            $equipe->setCompetitionId($id);

            $membresBrut = (string) $request->request->get('membres', '');
            $liste = array_filter(array_map('trim', explode(',', $membresBrut)));

            $equipe->setMembres(json_encode($liste, JSON_UNESCAPED_UNICODE));

            $equipe->setSeqId(1);
            $equipe->setDateCreation(new \DateTimeImmutable());
            $entityManager->persist($equipe);
            $entityManager->flush();
            $this->addFlash('success', 'Équipe inscrite avec succès !');
            return $this->redirectToRoute('app_default');
        }
        return $this->render('inscription_equipe/index.html.twig', [
            'FormulaireInscriptionEquipe' => $formulaire,
        ]);
    }
}
