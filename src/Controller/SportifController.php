<?php

namespace App\Controller;

use App\Repository\JoueurRepository;
use App\Repository\ObjectifRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/sportif')]
#[IsGranted('ROLE_JOUEUR')]
class SportifController extends AbstractController
{
    #[Route('', name: 'app_sportif')]
    public function index(
        JoueurRepository $joueurRepository,
        ObjectifRepository $objectifRepository
    ): Response {

        // Récupérer le joueur connecté
        $joueur = $joueurRepository->findOneBy([
            'utilisateur' => $this->getUser()
        ]);

        // Vérifier que le compte possède bien un profil joueur
        if (!$joueur) {
            throw $this->createAccessDeniedException(
                'Aucun profil joueur associé à ce compte.'
            );
        }

        // Récupérer uniquement les objectifs de ce joueur
        $objectifs = $objectifRepository->findBy(
            ['joueur' => $joueur],
            ['dateCreation' => 'DESC']
        );

        return $this->render('sportif/index.html.twig', [
            'joueur' => $joueur,
            'objectifs' => $objectifs,
        ]);
    }
}
