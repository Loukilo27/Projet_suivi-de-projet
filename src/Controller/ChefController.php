<?php

namespace App\Controller;

use App\Entity\Projet;
use App\Entity\User;
use App\Form\ProjetType;
use App\Repository\ProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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
     * Liste des projets suivis (7.3) + formulaire d'ajout dans une boîte de dialogue (7.4).
     */
    #[Route('/projets', name: 'app_chef_projets', methods: ['GET', 'POST'])]
    public function projets(Request $request, ProjetRepository $projetRepository, EntityManagerInterface $entityManager): Response
    {
        /** @var User $chef */
        $chef = $this->getUser();

        $projet = new Projet();
        $form = $this->createForm(ProjetType::class, $projet, [
            'action' => $this->generateUrl('app_chef_projets'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $projet->setChefDeProjet($chef);   // le chef de projet = celui qui crée le projet

            $entityManager->persist($projet);
            $entityManager->flush();

            $this->addFlash('success', sprintf('Le projet « %s » a été ajouté.', $projet->getNom()));

            // Après un envoi de formulaire réussi, on redirige (évite un double envoi si on actualise la page)
            return $this->redirectToRoute('app_chef_projets', [], Response::HTTP_SEE_OTHER);
        }

        // Si le formulaire a été envoyé avec des erreurs, la page est réaffichée
        // et la boîte de dialogue se rouvre avec les messages d'erreur.
        return $this->render('chef/projets.html.twig', [
            'projets' => $projetRepository->findByChefDeProjet($chef),
            'form' => $form,
        ]);
    }

    /**
     * Suppression d'un projet et de toutes ses tâches (7.5), après confirmation.
     */
    #[Route('/projets/{id}/supprimer', name: 'app_chef_projet_supprimer', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function supprimer(Projet $projet, Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $chef */
        $chef = $this->getUser();

        // Un chef ne peut supprimer que SES projets
        if ($projet->getChefDeProjet()?->getId() !== $chef->getId()) {
            throw $this->createAccessDeniedException('Ce projet ne vous appartient pas.');
        }

        // Vérifie le jeton anti-piratage envoyé par le formulaire de confirmation
        if (!$this->isCsrfTokenValid('supprimer-projet-'.$projet->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'La suppression a échoué (jeton invalide). Réessayez.');

            return $this->redirectToRoute('app_chef_projets', [], Response::HTTP_SEE_OTHER);
        }

        $nom = $projet->getNom();

        // Les tâches du projet sont supprimées avec lui (orphanRemoval + ON DELETE CASCADE)
        $entityManager->remove($projet);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Le projet « %s » et ses tâches ont été supprimés.', $nom));

        return $this->redirectToRoute('app_chef_projets', [], Response::HTTP_SEE_OTHER);
    }
}
