import { Controller } from '@hotwired/stimulus';

/*
 * Calendrier des tâches d'un projet (cahier des charges 7.2), avec FullCalendar.
 * Pour le chef du projet, il permet aussi de gérer les tâches (7.6 à 7.9) :
 *   - clic sur une tâche          -> boîte de modification pré-remplie (7.8)
 *   - icône ⋮ sur une tâche       -> menu popup pour changer l'état (7.7)
 *   - icône corbeille sur la tâche -> boîte de confirmation de suppression (7.9)
 *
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
    static targets = [
        'calendrier',
        // Boîte de modification
        'modalModification', 'formModification', 'modifDescription', 'modifDateDebut', 'modifDateFin',
        // Boîte de suppression
        'modalSuppression', 'formSuppression', 'messageSuppression',
        // Menu popup d'état
        'menuEtat', 'formEtat',
    ];

    static values = {
        evenements: Array,
        dateInitiale: String,
        peutModifier: Boolean,
        surbrillance: Number,
        urlModifier: String,
        urlEtat: String,
        urlSupprimer: String,
    };

    connect() {
        const evenements = this.evenementsValue.map((evenement) => ({
            ...evenement,
            backgroundColor: COULEURS[evenement.extendedProps.statut],
            borderColor: COULEURS[evenement.extendedProps.statut],
            classNames: ['tache-' + evenement.extendedProps.statut],
        }));

        const options = {
            locale: 'fr',
            height: 'auto',
            initialView: 'huitSemaines',
            initialDate: this.dateInitialeValue || undefined,
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'huitSemaines,quatreMois',
            },
            // Les deux vues demandées par le cahier des charges
            views: {
                huitSemaines: { type: 'dayGrid', duration: { weeks: 8 }, buttonText: '8 semaines' },
                quatreMois: { type: 'multiMonth', duration: { months: 4 }, multiMonthMaxColumns: 2, buttonText: '4 mois' },
            },
            events: evenements,
            eventDidMount: (info) => this.preparerTache(info),
        };

        // Pour le chef du projet : icônes sur les tâches + réaction aux clics
        if (this.peutModifierValue) {
            options.eventContent = (arg) => this.contenuTache(arg);
            options.eventClick = (info) => this.clicSurTache(info);
            this.calendrierTarget.classList.add('calendrier-modifiable');
        }

        this.calendrier = new window.FullCalendar.Calendar(this.calendrierTarget, options);
        this.calendrier.render();

        // Fermer le menu d'état en cliquant ailleurs ou avec la touche Échap
        this.fermerMenuSiClicAilleurs = this.fermerMenuSiClicAilleurs.bind(this);
        this.fermerMenuSiEchap = this.fermerMenuSiEchap.bind(this);
        document.addEventListener('click', this.fermerMenuSiClicAilleurs);
        document.addEventListener('keydown', this.fermerMenuSiEchap);
    }

    disconnect() {
        document.removeEventListener('click', this.fermerMenuSiClicAilleurs);
        document.removeEventListener('keydown', this.fermerMenuSiEchap);
        if (this.calendrier) {
            this.calendrier.destroy();
        }
    }

    // ------------------------------------------------------------------
    // Affichage des tâches
    // ------------------------------------------------------------------

    /** Infobulle au survol + surbrillance de la tâche qu'on vient d'ajouter/modifier. */
    preparerTache(info) {
        const infos = info.event.extendedProps;
        info.el.title = `${info.event.title}\n${infos.statutLabel} — ${infos.periode}`;

        if (this.surbrillanceValue && String(info.event.id) === String(this.surbrillanceValue)) {
            info.el.classList.add('tache-nouvelle');
        }
    }

    /** Contenu d'une tâche pour le chef : le texte + les icônes ⋮ (état) et corbeille (suppression). */
    contenuTache(arg) {
        const conteneur = document.createElement('div');
        conteneur.className = 'd-flex align-items-center w-100 overflow-hidden px-1';

        const titre = document.createElement('span');
        titre.className = 'fc-event-title text-truncate flex-grow-1';
        titre.textContent = arg.event.title; // textContent : le texte n'est jamais interprété comme du HTML

        conteneur.append(
            titre,
            this.creerIcone('bi-three-dots-vertical', 'etat', "Changer l'état"),
            this.creerIcone('bi-trash', 'supprimer', 'Supprimer la tâche'),
        );

        return { domNodes: [conteneur] };
    }

    creerIcone(classeIcone, action, libelle) {
        const icone = document.createElement('span');
        icone.className = 'tache-action';
        icone.dataset.actionTache = action;
        icone.title = libelle;
        icone.setAttribute('role', 'button');
        icone.innerHTML = `<i class="bi ${classeIcone}"></i>`;

        return icone;
    }

    // ------------------------------------------------------------------
    // Clics sur une tâche (chef du projet)
    // ------------------------------------------------------------------

    clicSurTache(info) {
        info.jsEvent.preventDefault();

        // Sur quoi a-t-on cliqué : une icône, ou la tâche elle-même ?
        const icone = info.jsEvent.target.closest('[data-action-tache]');
        const action = icone ? icone.dataset.actionTache : 'modifier';

        if (action === 'etat') {
            this.ouvrirMenuEtat(info.event, info.jsEvent);
        } else if (action === 'supprimer') {
            this.fermerMenu();
            this.ouvrirSuppression(info.event);
        } else {
            this.fermerMenu();
            this.ouvrirModification(info.event);
        }
    }

    /** 7.8 : boîte de modification pré-remplie avec les valeurs de la tâche. */
    ouvrirModification(evenement) {
        const formulaire = this.formModificationTarget;
        formulaire.action = this.urlPourTache(this.urlModifierValue, evenement.id);

        this.modifDescriptionTarget.value = evenement.title;
        this.modifDateDebutTarget.value = evenement.extendedProps.dateDebut;
        this.modifDateFinTarget.value = evenement.extendedProps.dateFin;

        // Efface d'éventuels messages d'erreur d'une tentative précédente
        formulaire.querySelectorAll('.is-invalid').forEach((champ) => champ.classList.remove('is-invalid'));
        formulaire.querySelectorAll('.invalid-feedback').forEach((message) => message.remove());

        window.bootstrap.Modal.getOrCreateInstance(this.modalModificationTarget).show();
    }

    /** 7.9 : boîte de confirmation de suppression. */
    ouvrirSuppression(evenement) {
        this.formSuppressionTarget.action = this.urlPourTache(this.urlSupprimerValue, evenement.id);
        this.messageSuppressionTarget.textContent = `Voulez-vous vraiment supprimer la tâche « ${evenement.title} » ?`;

        window.bootstrap.Modal.getOrCreateInstance(this.modalSuppressionTarget).show();
    }

    /** 7.7 : menu popup d'état, affiché à l'endroit du clic. */
    ouvrirMenuEtat(evenement, clic) {
        const menu = this.menuEtatTarget;
        this.formEtatTarget.action = this.urlPourTache(this.urlEtatValue, evenement.id);

        // Met en évidence l'état actuel de la tâche
        menu.querySelectorAll('button[name="etat"]').forEach((bouton) => {
            bouton.classList.toggle('active', bouton.value === evenement.extendedProps.etat);
        });

        // Affiche le menu sous la souris, sans dépasser de l'écran
        menu.classList.add('show');
        const x = Math.min(clic.clientX, window.innerWidth - menu.offsetWidth - 8);
        const y = Math.min(clic.clientY, window.innerHeight - menu.offsetHeight - 8);
        menu.style.left = `${x}px`;
        menu.style.top = `${y}px`;
    }

    fermerMenu() {
        if (this.hasMenuEtatTarget) {
            this.menuEtatTarget.classList.remove('show');
        }
    }

    fermerMenuSiClicAilleurs(evenement) {
        if (!this.hasMenuEtatTarget) {
            return;
        }
        const dansLeMenu = this.menuEtatTarget.contains(evenement.target);
        const surIconeEtat = evenement.target.closest('[data-action-tache="etat"]');
        if (!dansLeMenu && !surIconeEtat) {
            this.fermerMenu();
        }
    }

    fermerMenuSiEchap(evenement) {
        if (evenement.key === 'Escape') {
            this.fermerMenu();
        }
    }

    /** Les adresses sont générées par Symfony avec l'id 0 : on le remplace par l'id de la tâche. */
    urlPourTache(modele, id) {
        return modele.replace('/0/', `/${id}/`);
    }
}
