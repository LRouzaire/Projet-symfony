<?php

namespace App\Controller;

use App\Entity\Objectif;
use App\Entity\Joueur;
use App\Form\ObjectifType;
use App\Repository\ObjectifRepository;
use App\Entity\Competition;
use App\Form\InscriptionCompetitionType;
use App\Repository\CompetitionRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Entrainement;
use App\Entity\Entraineur;
use App\Form\EntrainementAnimateurType;
use App\Repository\EntrainementRepository;
use App\Repository\EntraineurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/animateur')]
#[IsGranted('ROLE_ENTRAINEUR')]
class AnimateurController extends AbstractController
{
    // Tableau de bord
    #[Route('', name: 'app_animateur')]
    public function index(): Response
    {
        return $this->render('animateur/index.html.twig');
    }

    // Récupérer l'entraîneur connecté
    private function getEntraineurConnecte(
        EntraineurRepository $entraineurRepository
    ): Entraineur {
        $entraineur = $entraineurRepository->findOneBy([
            'utilisateur' => $this->getUser()
        ]);

        if (!$entraineur) {
            throw $this->createAccessDeniedException(
                'Aucun profil entraîneur associé à ce compte.'
            );
        }

        return $entraineur;
    }

    // Afficher les entraînements de l'animateur
    #[Route('/entrainements', name: 'app_animateur_entrainements')]
    public function entrainements(
        EntrainementRepository $entrainementRepository,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $entrainements = $entrainementRepository->findBy(
            ['entraineur' => $entraineur],
            ['dateEntrainement' => 'ASC']
        );

        return $this->render('animateur/entrainements.html.twig', [
            'entrainements' => $entrainements,
        ]);
    }

    // Ajouter un entraînement
    #[Route('/entrainements/ajouter', name: 'app_animateur_entrainement_ajouter')]
    public function ajouterEntrainement(
        Request $request,
        EntityManagerInterface $entityManager,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $entrainement = new Entrainement();

        $form = $this->createForm(EntrainementAnimateurType::class, $entrainement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entrainement->setEntraineur($entraineur);

            $entityManager->persist($entrainement);
            $entityManager->flush();

            $this->addFlash('success', 'Entraînement ajouté avec succès.');

            return $this->redirectToRoute('app_animateur_entrainements');
        }

        return $this->render('animateur/ajouter_entrainement.html.twig', [
            'form' => $form,
        ]);
    }

    // Vérifier qu'un entraînement appartient à l'animateur
    private function verifierEntrainement(
        Entrainement $entrainement,
        Entraineur $entraineur
    ): void {
        if ($entrainement->getEntraineur() !== $entraineur) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas gérer cet entraînement.'
            );
        }
    }

    // Modifier un entraînement
    #[Route('/entrainements/{id}/modifier', name: 'app_animateur_entrainement_modifier')]
    public function modifierEntrainement(
        Entrainement $entrainement,
        Request $request,
        EntityManagerInterface $entityManager,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $this->verifierEntrainement($entrainement, $entraineur);

        $form = $this->createForm(EntrainementAnimateurType::class, $entrainement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Entraînement modifié avec succès.');

            return $this->redirectToRoute('app_animateur_entrainements');
        }

        return $this->render('animateur/modifier_entrainement.html.twig', [
            'form' => $form,
        ]);
    }

    // Supprimer un entraînement
    #[Route('/entrainements/{id}/supprimer', name: 'app_animateur_entrainement_supprimer', methods: ['POST'])]
    public function supprimerEntrainement(
        Entrainement $entrainement,
        Request $request,
        EntityManagerInterface $entityManager,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $this->verifierEntrainement($entrainement, $entraineur);

        if ($this->isCsrfTokenValid(
            'supprimer_entrainement_' . $entrainement->getId(),
            $request->request->get('_token')
        )) {
            $entityManager->remove($entrainement);
            $entityManager->flush();

            $this->addFlash('success', 'Entraînement supprimé avec succès.');
        }

        return $this->redirectToRoute('app_animateur_entrainements');
    }

    // Afficher les équipes suivies par l'animateur
    #[Route('/equipes', name: 'app_animateur_equipes')]
    public function equipes(
        EntrainementRepository $entrainementRepository,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $entrainements = $entrainementRepository->createQueryBuilder('e')
            ->join('e.equipe', 'equipe')
            ->where('e.entraineur = :entraineur')
            ->setParameter('entraineur', $entraineur)
            ->orderBy('equipe.nom', 'ASC')
            ->getQuery()
            ->getResult();

        $equipes = [];

        foreach ($entrainements as $entrainement) {
            $equipe = $entrainement->getEquipe();

            // Éviter les doublons
            if (!in_array($equipe, $equipes, true)) {
                $equipes[] = $equipe;
            }
        }

        return $this->render('animateur/equipes.html.twig', [
            'equipes' => $equipes,
        ]);
    }

    // Afficher les compétitions
    #[Route('/competitions', name: 'app_animateur_competitions')]
    public function competitions(
        CompetitionRepository $competitionRepository,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $form = $this->createForm(InscriptionCompetitionType::class, null, [
            'entraineur' => $entraineur,
            'action' => $this->generateUrl('app_animateur_competition_inscrire'),
            'method' => 'POST',
        ]);

        return $this->render('animateur/competitions.html.twig', [
            'competitions' => $competitionRepository->findBy([], [
                'dateDebut' => 'ASC'
            ]),
            'form' => $form->createView(),
        ]);
    }

    // Inscrire une équipe à une compétition
    #[Route('/competitions/inscrire', name: 'app_animateur_competition_inscrire', methods: ['POST'])]
    public function inscrireCompetition(
        Request $request,
        EntraineurRepository $entraineurRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $form = $this->createForm(InscriptionCompetitionType::class, null, [
            'entraineur' => $entraineur,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $competition = $form->get('competition')->getData();
            $equipe = $form->get('equipe')->getData();

            if ($competition->getEquipes()->contains($equipe)) {
                $this->addFlash('warning', 'Cette équipe est déjà inscrite à cette compétition.');
            } else {
                $competition->addEquipe($equipe);
                $entityManager->flush();

                $this->addFlash('success', 'L’équipe a bien été inscrite à la compétition.');
            }
        }

        return $this->redirectToRoute('app_animateur_competitions');
    }

    // Afficher les objectifs des joueurs de l'animateur
    #[Route('/objectifs', name: 'app_animateur_objectifs')]
    public function objectifs(
        ObjectifRepository $objectifRepository,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $objectifs = $objectifRepository->createQueryBuilder('o')
            ->join('o.joueur', 'j')
            ->join('j.equipe', 'e')
            ->join('e.entrainements', 'entrainement')
            ->where('entrainement.entraineur = :entraineur')
            ->setParameter('entraineur', $entraineur)
            ->orderBy('o.dateCreation', 'DESC')
            ->distinct()
            ->getQuery()
            ->getResult();

        return $this->render('animateur/objectifs.html.twig', [
            'objectifs' => $objectifs,
        ]);
    }

    // Ajouter un objectif sportif
    #[Route('/objectifs/ajouter', name: 'app_animateur_objectif_ajouter')]
    public function ajouterObjectif(
        Request $request,
        EntityManagerInterface $entityManager,
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $objectif = new Objectif();
        $objectif->setDateCreation(new \DateTime());

        $form = $this->createForm(ObjectifType::class, $objectif, [
            'entraineur' => $entraineur,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($objectif);
            $entityManager->flush();

            $this->addFlash('success', 'Objectif ajouté avec succès.');

            return $this->redirectToRoute('app_animateur_objectifs');
        }

        return $this->render('animateur/ajouter_objectif.html.twig', [
            'form' => $form,
        ]);
    }

    // Modifier un objectif sportif
    #[Route('/objectifs/{id}/modifier', name: 'app_animateur_objectif_modifier')]
    public function modifierObjectif(
        Objectif $objectif,
        Request $request,
        EntityManagerInterface $entityManager,
        EntraineurRepository $entraineurRepository,
        EntrainementRepository $entrainementRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $this->verifierObjectif($objectif, $entraineur, $entrainementRepository);

        $form = $this->createForm(ObjectifType::class, $objectif, [
            'entraineur' => $entraineur,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Objectif modifié avec succès.');

            return $this->redirectToRoute('app_animateur_objectifs');
        }

        return $this->render('animateur/modifier_objectif.html.twig', [
            'form' => $form,
        ]);
    }

    // Supprimer un objectif sportif
    #[Route('/objectifs/{id}/supprimer', name: 'app_animateur_objectif_supprimer', methods: ['POST'])]
    public function supprimerObjectif(
        Objectif $objectif,
        Request $request,
        EntityManagerInterface $entityManager,
        EntraineurRepository $entraineurRepository,
        EntrainementRepository $entrainementRepository
    ): Response {
        $entraineur = $this->getEntraineurConnecte($entraineurRepository);

        $this->verifierObjectif($objectif, $entraineur, $entrainementRepository);

        if ($this->isCsrfTokenValid(
            'supprimer_objectif_' . $objectif->getId(),
            $request->request->get('_token')
        )) {
            $entityManager->remove($objectif);
            $entityManager->flush();

            $this->addFlash('success', 'Objectif supprimé avec succès.');
        }

        return $this->redirectToRoute('app_animateur_objectifs');
    }

    // Vérifier qu'un objectif appartient aux équipes de l'animateur
    private function verifierObjectif(
        Objectif $objectif,
        Entraineur $entraineur,
        EntrainementRepository $entrainementRepository
    ): void {
        $joueur = $objectif->getJoueur();
        $equipe = $joueur->getEquipe();

        $entrainements = $entrainementRepository->findBy([
            'entraineur' => $entraineur,
            'equipe' => $equipe,
        ]);

        if (count($entrainements) === 0) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas gérer les objectifs des joueurs qui ne font pas partie de vos équipes.'
            );
        }
    }
}
