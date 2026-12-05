<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ProjetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace du chef de projet.
 * Toutes les URL commencent par /chef : réservées au rôle ROLE_CHEF_PROJET (voir access_control dans security.yaml).
 */
#[Route('/chef')]
class ChefController extends AbstractController
{
    /**
     * Liste des projets suivis par le chef connecté (cahier des charges 7.3).
     */
    #[Route('/projets', name: 'app_chef_projets')]
    public function projets(ProjetRepository $projetRepository): Response
    {
        /** @var User $chef */
        $chef = $this->getUser();

        return $this->render('chef/projets.html.twig', [
            'projets' => $projetRepository->findByChefDeProjet($chef),
        ]);
    }
}
