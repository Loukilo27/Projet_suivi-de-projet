<?php

namespace App\Controller;

use App\Entity\Projet;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page d'un projet : ses tâches dans un calendrier (cahier des charges 7.2).
 */
class ProjetController extends AbstractController
{
    // {id} dans l'URL -> Symfony va chercher le Projet correspondant tout seul (404 s'il n'existe pas)
    #[Route('/projet/{id}', name: 'app_projet_show', requirements: ['id' => '\d+'])]
    public function show(Projet $projet): Response
    {
        // Chaque tâche devient un "événement" pour le calendrier FullCalendar
        $evenements = [];
        foreach ($projet->getTaches() as $tache) {
            $evenements[] = [
                'id' => $tache->getId(),
                'title' => $tache->getDescription(),
                'start' => $tache->getDateDebut()->format('Y-m-d'),
                // Pour FullCalendar, la date de fin est EXCLUE : on ajoute un jour
                // pour que la tâche s'affiche bien jusqu'à sa date de fin incluse.
                'end' => $tache->getDateFin()->modify('+1 day')->format('Y-m-d'),
                'allDay' => true,
                'extendedProps' => [
                    'statut' => $tache->getStatut(),
                    'statutLabel' => $tache->getStatutLabel(),
                    'periode' => sprintf(
                        'du %s au %s',
                        $tache->getDateDebut()->format('d/m/Y'),
                        $tache->getDateFin()->format('d/m/Y'),
                    ),
                ],
            ];
        }

        // Date affichée à l'ouverture du calendrier :
        // - projet en cours : 2 semaines avant aujourd'hui (pour voir aussi les tâches récemment en retard),
        //   sans remonter avant le début du projet ;
        // - projet passé ou futur : le début du projet.
        $aujourdhui = new \DateTimeImmutable('today');
        if ($aujourdhui >= $projet->getDateDebut() && $aujourdhui <= $projet->getDateFin()) {
            $dateInitiale = max($aujourdhui->modify('-2 weeks'), $projet->getDateDebut());
        } else {
            $dateInitiale = $projet->getDateDebut();
        }

        return $this->render('projet/show.html.twig', [
            'projet' => $projet,
            'evenements' => $evenements,
            'date_initiale' => $dateInitiale->format('Y-m-d'),
        ]);
    }
}
