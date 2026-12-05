import { Controller } from '@hotwired/stimulus';

/*
 * Petit contrôleur Stimulus pour les boîtes de dialogue Bootstrap.
 *
 * Utilisation dans Twig :
 *   <div class="modal fade" data-controller="modal" data-modal-ouvrir-value="true">
 *
 * Si "ouvrir" vaut true (par exemple quand un formulaire a été envoyé avec des erreurs),
 * la boîte de dialogue s'ouvre automatiquement à l'affichage de la page.
 */
export default class extends Controller {
    static values = { ouvrir: Boolean };

    connect() {
        if (this.ouvrirValue) {
            window.bootstrap.Modal.getOrCreateInstance(this.element).show();
        }
    }
}
