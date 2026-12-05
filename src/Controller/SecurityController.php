<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Connexion / déconnexion.
 * La vérification de l'e-mail et du mot de passe est faite par Symfony (form_login dans security.yaml) :
 * ce contrôleur ne fait qu'afficher le formulaire.
 */
class SecurityController extends AbstractController
{
    /**
     * Formulaire de connexion (cahier des charges 7.3 et 7.11).
     * En cas d'erreur, Symfony revient ici avec le message d'erreur : c'est la "boucle" du cahier des charges.
     */
    #[Route('/connexion', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Déjà connecté ? Inutile d'afficher le formulaire
        if ($this->getUser()) {
            return $this->redirectToRoute('app_apres_connexion');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),  // pré-remplit l'e-mail après une erreur
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    /**
     * Après une connexion réussie : chacun est envoyé vers sa page d'accueil.
     */
    #[Route('/apres-connexion', name: 'app_apres_connexion')]
    public function apresConnexion(): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_chefs');
        }

        if ($this->isGranted('ROLE_CHEF_PROJET')) {
            return $this->redirectToRoute('app_chef_projets');
        }

        return $this->redirectToRoute('app_accueil');
    }

    /**
     * Déconnexion : cette méthode n'est jamais exécutée,
     * Symfony intercepte l'adresse /deconnexion (logout dans security.yaml).
     */
    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Intercepté par la clé "logout" du pare-feu dans security.yaml.');
    }
}
