import { Controller } from '@hotwired/stimulus';

/*
 * Calendrier des tâches d'un projet (cahier des charges 7.2), avec FullCalendar.
 *
 * Utilisation dans Twig :
 *   <div data-controller="calendrier"
 *        data-calendrier-evenements-value="{{ evenements|json_encode }}"
 *        data-calendrier-date-initiale-value="2026-12-05"></div>
 *
 * Deux vues : "8 semaines" et "4 mois".
 * FullCalendar est chargé dans base.html.twig (window.FullCalendar).
 */

// Une couleur par état (les mêmes que les badges Bootstrap)
const COULEURS = {
    pas_commence: '#6c757d', // gris
    en_cours: '#0d6efd', // bleu
    fini: '#198754', // vert
    en_retard: '#dc3545', // rouge
};

export default class extends Controller {
    static values = {
        evenements: Array,
        dateInitiale: String,
    };

    connect() {
        const evenements = this.evenementsValue.map((evenement) => ({
            ...evenement,
            backgroundColor: COULEURS[evenement.extendedProps.statut],
            borderColor: COULEURS[evenement.extendedProps.statut],
            classNames: ['tache-' + evenement.extendedProps.statut],
        }));

        this.calendrier = new window.FullCalendar.Calendar(this.element, {
            locale: 'fr',
            height: 'auto',
            initialView: 'huitSemaines',
            initialDate: this.dateInitialeValue || undefined,

            // Barre du haut : navigation à gauche, titre au centre, choix de la vue à droite
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'huitSemaines,quatreMois',
            },

            // Les deux vues demandées par le cahier des charges
            views: {
                huitSemaines: {
                    type: 'dayGrid',
                    duration: { weeks: 8 },
                    buttonText: '8 semaines',
                },
                quatreMois: {
                    type: 'multiMonth',
                    duration: { months: 4 },
                    multiMonthMaxColumns: 2,
                    buttonText: '4 mois',
                },
            },

            events: evenements,

            // Infobulle au survol d'une tâche : description, état et dates
            eventDidMount: (info) => {
                const infos = info.event.extendedProps;
                info.el.title = `${info.event.title}\n${infos.statutLabel} — ${infos.periode}`;
            },
        });

        this.calendrier.render();
    }

    // Quand on quitte la page, on libère le calendrier
    disconnect() {
        if (this.calendrier) {
            this.calendrier.destroy();
        }
    }
}
