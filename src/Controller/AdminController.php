<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Form\JoueurType;
use App\Entity\Joueur;
use App\Repository\UtilisateurRepository;
use App\Entity\Utilisateur;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Form\EquipeType;
use App\Repository\EntraineurRepository;
use App\Form\EntraineurType;
use App\Entity\Entraineur;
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


    // Ajouter un joueur
    #[Route('/joueurs/ajouter', name: 'app_admin_joueur_ajouter')]
    public function ajouterJoueur(
        Request $request,
        EntityManagerInterface $entityManager,
        UtilisateurRepository $utilisateurRepository,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $joueur = new Joueur();

        $form = $this->createForm(JoueurType::class, $joueur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Récupération des informations du compte
            $prenom = $form->get('prenom')->getData();
            $nom = $form->get('nom')->getData();
            $email = $form->get('email')->getData();
            $motDePasse = $form->get('password')->getData();

            // Vérification de l'adresse e-mail
            $utilisateurExistant = $utilisateurRepository->findOneBy([
                'email' => $email,
            ]);

            if ($utilisateurExistant) {
                $this->addFlash('error', 'Cette adresse e-mail est déjà utilisée.');

                return $this->redirectToRoute('app_admin_joueur_ajouter');
            }

            // Création du compte utilisateur
            $utilisateur = new Utilisateur();
            $utilisateur->setPrenom($prenom);
            $utilisateur->setNom($nom);
            $utilisateur->setEmail($email);
            $utilisateur->setRole('ROLE_JOUEUR');

            // Hachage du mot de passe
            $utilisateur->setPassword(
                $passwordHasher->hashPassword($utilisateur, $motDePasse)
            );

            // Association du compte au profil sportif
            $joueur->setUtilisateur($utilisateur);

            // Enregistrement en base de données
            $entityManager->persist($joueur);
            $entityManager->flush();

            $this->addFlash('success', 'Le joueur a été créé avec succès.');

            return $this->redirectToRoute('app_admin_joueurs');
        }

        return $this->render('admin/ajouter_joueur.html.twig', [
            'form' => $form,
                ]);
        }

    // Modifier un joueur
    #[Route('/joueurs/{id}/modifier', name: 'app_admin_joueur_modifier')]
    public function modifierJoueur(
        Joueur $joueur,
        Request $request,
        EntityManagerInterface $entityManager,
        UtilisateurRepository $utilisateurRepository,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $utilisateur = $joueur->getUtilisateur();

        $form = $this->createForm(JoueurType::class, $joueur);

        // Préremplir les champs du compte utilisateur
        $form->get('prenom')->setData($utilisateur->getPrenom());
        $form->get('nom')->setData($utilisateur->getNom());
        $form->get('email')->setData($utilisateur->getEmail());

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();

            // Vérifier que l'adresse e-mail n'est pas utilisée par un autre compte
            $utilisateurExistant = $utilisateurRepository->findOneBy([
                'email' => $email,
            ]);

            if ($utilisateurExistant !== null && $utilisateurExistant !== $utilisateur) {
                $this->addFlash('error', 'Cette adresse e-mail est déjà utilisée.');

                return $this->redirectToRoute('app_admin_joueur_modifier', [
                    'id' => $joueur->getId(),
                ]);
            }

            // Mettre à jour les informations du compte
            $utilisateur->setPrenom($form->get('prenom')->getData());
            $utilisateur->setNom($form->get('nom')->getData());
            $utilisateur->setEmail($email);

            // Modifier le mot de passe uniquement si un nouveau est saisi
            $nouveauMotDePasse = $form->get('password')->getData();

            if ($nouveauMotDePasse) {
                $utilisateur->setPassword(
                    $passwordHasher->hashPassword($utilisateur, $nouveauMotDePasse)
                );
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le joueur a été modifié avec succès.');

            return $this->redirectToRoute('app_admin_joueurs');
        }

        return $this->render('admin/modifier_joueur.html.twig', [
            'form' => $form,
            'joueur' => $joueur,
        ]);
    }

    // Supprimer un joueur
    #[Route('/joueurs/{id}/supprimer', name: 'app_admin_joueur_supprimer', methods: ['POST'])]
    public function supprimerJoueur(
        Joueur $joueur,
        Request $request,
        EntityManagerInterface $entityManager
    ): RedirectResponse {

        // Vérification du jeton CSRF
        if (!$this->isCsrfTokenValid(
            'supprimer_joueur_' . $joueur->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Vérification des objectifs et performances
        if (
            !$joueur->getObjectifs()->isEmpty()
            || !$joueur->getPerformances()->isEmpty()
        ) {
            $this->addFlash(
                'error',
                'Impossible de supprimer ce joueur : des objectifs ou des performances lui sont associés.'
            );

            return $this->redirectToRoute('app_admin_joueurs');
        }

        // Suppression du joueur
        $entityManager->remove($joueur);
        $entityManager->flush();

        $this->addFlash('success', 'Le joueur a été supprimé avec succès.');

        return $this->redirectToRoute('app_admin_joueurs');
    }
    // Liste des entraîneurs
    #[Route('/entraineurs', name: 'app_admin_entraineurs')]
    public function entraineurs(
        EntraineurRepository $entraineurRepository
    ): Response {
        $entraineurs = $entraineurRepository->findAll();

        return $this->render('admin/entraineurs.html.twig', [
            'entraineurs' => $entraineurs,
        ]);
    }

    #[Route('/entraineurs/ajouter', name: 'app_admin_entraineur_ajouter')]
    public function ajouterEntraineur(
        Request $request,
        EntityManagerInterface $entityManager,
        UtilisateurRepository $utilisateurRepository,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $entraineur = new Entraineur();

        $form = $this->createForm(EntraineurType::class, $entraineur);

        // Ajout des champs du compte utilisateur
        $form->add('prenom', \Symfony\Component\Form\Extension\Core\Type\TextType::class, [
            'mapped' => false,
            'label' => 'Prénom',
        ]);

        $form->add('nom', \Symfony\Component\Form\Extension\Core\Type\TextType::class, [
            'mapped' => false,
            'label' => 'Nom',
        ]);

        $form->add('email', \Symfony\Component\Form\Extension\Core\Type\EmailType::class, [
            'mapped' => false,
            'label' => 'Adresse e-mail',
        ]);

        $form->add('password', \Symfony\Component\Form\Extension\Core\Type\PasswordType::class, [
            'mapped' => false,
            'label' => 'Mot de passe',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();

            // Vérifier si l'adresse e-mail existe déjà
            if ($utilisateurRepository->findOneBy(['email' => $email])) {
                $this->addFlash('error', 'Cette adresse e-mail est déjà utilisée.');
                return $this->redirectToRoute('app_admin_entraineur_ajouter');
            }

            // Création du compte utilisateur
            $utilisateur = new Utilisateur();
            $utilisateur->setPrenom($form->get('prenom')->getData());
            $utilisateur->setNom($form->get('nom')->getData());
            $utilisateur->setEmail($email);
            $utilisateur->setRole('ROLE_ENTRAINEUR');

            $utilisateur->setPassword(
                $passwordHasher->hashPassword(
                    $utilisateur,
                    $form->get('password')->getData()
                )
            );

            // Association du compte à la fiche entraîneur
            $entraineur->setUtilisateur($utilisateur);

            $entityManager->persist($utilisateur);
            $entityManager->persist($entraineur);
            $entityManager->flush();

            $this->addFlash('success', 'L’entraîneur a été créé avec succès.');

            return $this->redirectToRoute('app_admin_entraineurs');
        }

        return $this->render('admin/ajouter_entraineur.html.twig', [
            'form' => $form,
        ]);
    }



}
