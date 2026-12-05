<?php

namespace App\Controller;

use App\Entity\Projet;
use App\Entity\Tache;
use App\Entity\User;
use App\Enum\EtatTache;
use App\Form\TacheType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page d'un projet : calendrier des tâches (7.2) et, pour le chef du projet,
 * gestion des tâches depuis le calendrier (7.6 à 7.9).
 *
 * Les actions de gestion ont des URL en /chef/... : elles sont donc réservées
 * au rôle ROLE_CHEF_PROJET (access_control), et on vérifie en plus que
 * le chef connecté est bien le chef de CE projet.
 */
class ProjetController extends AbstractController
{
    // Nom du jeton anti-piratage utilisé par le menu d'état et la suppression
    private const JETON_TACHES = 'gestion-taches';

    /**
     * Affichage du projet. Paramètres d'URL facultatifs :
     *   ?date=2026-12-05  -> date sur laquelle centrer le calendrier
     *   ?nouvelle=12      -> tâche à mettre en surbrillance (celle qu'on vient d'ajouter/modifier)
     */
    #[Route('/projet/{id}', name: 'app_projet_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Projet $projet, Request $request): Response
    {
        return $this->afficherPage(
            $projet,
            date: $request->query->getString('date'),
            surbrillance: $request->query->getInt('nouvelle'),
        );
    }

    /**
     * Ajout d'une tâche (7.6). Elle est "pas commencé" par défaut (7.7).
     */
    #[Route('/chef/projets/{id}/taches', name: 'app_chef_tache_ajouter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ajouterTache(Projet $projet, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->verifierChefDuProjet($projet);

        $tache = new Tache();
        $form = $this->creerFormulaireAjout($projet, $tache);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $projet->addTache($tache);
            $entityManager->persist($tache);
            $entityManager->flush();

            $this->addFlash('success', 'La tâche a été ajoutée.');

            // Le calendrier s'affiche centré sur la nouvelle tâche, mise en surbrillance (7.6)
            return $this->redirectVersTache($tache);
        }

        // Erreurs : la page est réaffichée avec la boîte d'ajout ouverte et les messages
        return $this->afficherPage($projet, formAjout: $form);
    }

    /**
     * Modification d'une tâche (7.8).
     */
    #[Route('/chef/taches/{id}/modifier', name: 'app_chef_tache_modifier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function modifierTache(Tache $tache, Request $request, EntityManagerInterface $entityManager): Response
    {
        $projet = $tache->getProjet();
        $this->verifierChefDuProjet($projet);

        $form = $this->creerFormulaireModification($tache);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'La tâche a été modifiée.');

            return $this->redirectVersTache($tache);
        }

        // Le formulaire a déjà recopié les valeurs (invalides) dans la tâche :
        // on recharge la tâche depuis la base pour que le calendrier reste correct.
        // Le formulaire, lui, garde ce que le chef a tapé, pour afficher les erreurs.
        $entityManager->refresh($tache);

        return $this->afficherPage($projet, formModification: $form);
    }

    /**
     * Changement d'état depuis le menu popup (7.7).
     */
    #[Route('/chef/taches/{id}/etat', name: 'app_chef_tache_etat', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changerEtat(Tache $tache, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->verifierChefDuProjet($tache->getProjet());

        if (!$this->isCsrfTokenValid(self::JETON_TACHES, $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action refusée (jeton invalide). Réessayez.');

            return $this->redirectVersTache($tache, surbrillance: false);
        }

        // tryFrom() renvoie null si la valeur envoyée n'est pas un état valide
        $etat = EtatTache::tryFrom($request->getPayload()->getString('etat'));
        if (null === $etat) {
            $this->addFlash('danger', 'État inconnu.');

            return $this->redirectVersTache($tache, surbrillance: false);
        }

        $tache->setEtat($etat);
        $entityManager->flush();

        $this->addFlash('success', sprintf('« %s » : %s.', $tache->getDescription(), $etat->label()));

        return $this->redirectVersTache($tache);
    }

    /**
     * Suppression d'une tâche avec confirmation (7.9).
     */
    #[Route('/chef/taches/{id}/supprimer', name: 'app_chef_tache_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerTache(Tache $tache, Request $request, EntityManagerInterface $entityManager): Response
    {
        $projet = $tache->getProjet();
        $this->verifierChefDuProjet($projet);

        $date = $tache->getDateDebut()->format('Y-m-d');   // pour rester au même endroit du calendrier

        if (!$this->isCsrfTokenValid(self::JETON_TACHES, $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'La suppression a échoué (jeton invalide). Réessayez.');
        } else {
            $description = $tache->getDescription();
            $projet->removeTache($tache);       // orphanRemoval : la tâche est supprimée
            $entityManager->flush();

            $this->addFlash('success', sprintf('La tâche « %s » a été supprimée.', $description));
        }

        return $this->redirectToRoute('app_projet_show', ['id' => $projet->getId(), 'date' => $date], Response::HTTP_SEE_OTHER);
    }

    // ------------------------------------------------------------------
    // Méthodes utilitaires (privées)
    // ------------------------------------------------------------------

    /**
     * Construit la page du projet. Utilisée par show() et quand un formulaire contient des erreurs.
     */
    private function afficherPage(
        Projet $projet,
        string $date = '',
        int $surbrillance = 0,
        ?FormInterface $formAjout = null,
        ?FormInterface $formModification = null,
    ): Response {
        $peutModifier = $this->estChefDuProjet($projet);

        // Formulaires (seulement pour le chef du projet)
        if ($peutModifier) {
            $formAjout ??= $this->creerFormulaireAjout($projet, $this->nouvelleTachePreremplie($projet));
            // Formulaire de modification "vide" : rempli en JavaScript quand on clique sur une tâche
            $formModification ??= $this->creerFormulaireModification(new Tache());
        }

        return $this->render('projet/show.html.twig', [
            'projet' => $projet,
            'evenements' => $this->evenementsCalendrier($projet),
            'date_initiale' => $this->dateInitiale($projet, $date),
            'surbrillance' => $surbrillance,
            'peut_modifier' => $peutModifier,
            'jeton_taches' => self::JETON_TACHES,
            'form_ajout' => $formAjout,
            'form_modification' => $formModification,
        ]);
    }

    /**
     * Chaque tâche devient un "événement" pour le calendrier FullCalendar.
     *
     * @return array<int, array<string, mixed>>
     */
    private function evenementsCalendrier(Projet $projet): array
    {
        $evenements = [];
        foreach ($projet->getTaches() as $tache) {
            $evenements[] = [
                'id' => $tache->getId(),
                'title' => $tache->getDescription(),
                'start' => $tache->getDateDebut()->format('Y-m-d'),
                // Pour FullCalendar, la date de fin est EXCLUE : on ajoute un jour
                'end' => $tache->getDateFin()->modify('+1 day')->format('Y-m-d'),
                'allDay' => true,
                'extendedProps' => [
                    'statut' => $tache->getStatut(),
                    'statutLabel' => $tache->getStatutLabel(),
                    'etat' => $tache->getEtat()->value,
                    'periode' => sprintf('du %s au %s', $tache->getDateDebut()->format('d/m/Y'), $tache->getDateFin()->format('d/m/Y')),
                    // Valeurs brutes pour pré-remplir la boîte de modification (7.8)
                    'dateDebut' => $tache->getDateDebut()->format('Y-m-d'),
                    'dateFin' => $tache->getDateFin()->format('Y-m-d'),
                ],
            ];
        }

        return $evenements;
    }

    /**
     * Date sur laquelle le calendrier s'ouvre.
     */
    private function dateInitiale(Projet $projet, string $date): string
    {
        // 1. Date demandée dans l'URL (après un ajout ou une modification)
        $demandee = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (false !== $demandee) {
            return $demandee->format('Y-m-d');
        }

        // 2. Projet en cours : 2 semaines avant aujourd'hui (sans remonter avant le début du projet)
        $aujourdhui = new \DateTimeImmutable('today');
        if ($aujourdhui >= $projet->getDateDebut() && $aujourdhui <= $projet->getDateFin()) {
            return max($aujourdhui->modify('-2 weeks'), $projet->getDateDebut())->format('Y-m-d');
        }

        // 3. Projet passé ou futur : le début du projet
        return $projet->getDateDebut()->format('Y-m-d');
    }

    /** Nouvelle tâche avec des dates pré-remplies : aujourd'hui, ou le début du projet s'il n'a pas commencé. */
    private function nouvelleTachePreremplie(Projet $projet): Tache
    {
        $date = max(new \DateTimeImmutable('today'), $projet->getDateDebut());

        return (new Tache())->setDateDebut($date)->setDateFin($date);
    }

    private function creerFormulaireAjout(Projet $projet, Tache $tache): FormInterface
    {
        // "Named" : deux formulaires de tâche sur la même page, il leur faut des noms différents
        return $this->container->get('form.factory')->createNamed('tache_ajout', TacheType::class, $tache, [
            'action' => $this->generateUrl('app_chef_tache_ajouter', ['id' => $projet->getId()]),
        ]);
    }

    private function creerFormulaireModification(Tache $tache): FormInterface
    {
        return $this->container->get('form.factory')->createNamed('tache_modification', TacheType::class, $tache, [
            // Pour le formulaire "vide", l'adresse contient 0 : JavaScript remplace 0 par l'id de la tâche cliquée
            'action' => $this->generateUrl('app_chef_tache_modifier', ['id' => $tache->getId() ?? 0]),
        ]);
    }

    private function redirectVersTache(Tache $tache, bool $surbrillance = true): Response
    {
        $parametres = [
            'id' => $tache->getProjet()->getId(),
            'date' => $tache->getDateDebut()->format('Y-m-d'),
        ];
        if ($surbrillance) {
            $parametres['nouvelle'] = $tache->getId();
        }

        return $this->redirectToRoute('app_projet_show', $parametres, Response::HTTP_SEE_OTHER);
    }

    private function estChefDuProjet(Projet $projet): bool
    {
        $utilisateur = $this->getUser();

        return $utilisateur instanceof User
            && $this->isGranted('ROLE_CHEF_PROJET')
            && $projet->getChefDeProjet()?->getId() === $utilisateur->getId();
    }

    private function verifierChefDuProjet(Projet $projet): void
    {
        if (!$this->estChefDuProjet($projet)) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas le chef de ce projet.');
        }
    }
}
