<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Form\EquipeType;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\JoueurRepository;
use App\Repository\EquipeRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    // Page d'accueil de l'administration
    #[Route('', name: 'app_admin')]
    public function index(): Response
    {
        return $this->render('admin/index.html.twig');
    }

    // Liste des joueurs
    #[Route('/joueurs', name: 'app_admin_joueurs')]
    public function joueurs(JoueurRepository $joueurRepository): Response
    {
        $joueurs = $joueurRepository->findAll();

        return $this->render('admin/joueurs.html.twig', [
            'joueurs' => $joueurs,
        ]);
    }

    //Liste des Equipes 
    #[Route('/equipes', name: 'app_admin_equipes')]
    public function equipes(EquipeRepository $equipeRepository): Response
    {
    $equipes = $equipeRepository->findAll();

    return $this->render('admin/equipes.html.twig', [
            'equipes' => $equipes,
        ]);
    }

    
    #[Route('/equipes/ajouter', name: 'app_admin_equipe_ajouter')]
    public function ajouterEquipe(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $equipe = new Equipe();

        $form = $this->createForm(EquipeType::class, $equipe);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($equipe);
            $entityManager->flush();

            $this->addFlash('success', 'L’équipe a été créée avec succès.');

            return $this->redirectToRoute('app_admin_equipes');
        }

        return $this->render('admin/ajouter_equipe.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/equipes/{id}/modifier', name: 'app_admin_equipe_modifier')]
    public function modifierEquipe(
        Equipe $equipe,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(EquipeType::class, $equipe);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'L’équipe a été modifiée avec succès.');

            return $this->redirectToRoute('app_admin_equipes');
        }

        return $this->render('admin/modifier_equipe.html.twig', [
            'form' => $form,
            'equipe' => $equipe,
        ]);
    }

    #[Route('/equipes/{id}/supprimer', name: 'app_admin_equipe_supprimer', methods: ['POST'])]
    public function supprimerEquipe(
        Equipe $equipe,
        Request $request,
        EntityManagerInterface $entityManager
    ): RedirectResponse {
    if (!$this->isCsrfTokenValid(
        'supprimer_equipe_' . $equipe->getId(),
        $request->request->get('_token')
    )) {
        throw $this->createAccessDeniedException('Jeton CSRF invalide.');
    }

        if (!$equipe->getJoueurs()->isEmpty() || !$equipe->getEntrainements()->isEmpty()) {
            $this->addFlash(
                'error',
                'Impossible de supprimer cette équipe : des joueurs ou des entraînements y sont associés.'
        );

        return $this->redirectToRoute('app_admin_equipes');
    }

    $entityManager->remove($equipe);
    $entityManager->flush();

    $this->addFlash('success', 'L’équipe a été supprimée avec succès.');

        return $this->redirectToRoute('app_admin_equipes');
    }




}
