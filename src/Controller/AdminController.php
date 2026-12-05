<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace administrateur.
 * Toutes les URL commencent par /admin : réservées au rôle ROLE_ADMIN (voir access_control dans security.yaml).
 */
#[Route('/admin')]
class AdminController extends AbstractController
{
    /**
     * Liste des chefs de projet (cahier des charges 7.11).
     * Page provisoire : le contenu (liste paginée, ajout, suppression) arrive à l'étape 7.
     */
    #[Route('/chefs', name: 'app_admin_chefs')]
    public function chefs(): Response
    {
        return $this->render('admin/chefs.html.twig');
    }
}
