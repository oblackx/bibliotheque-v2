/**
 * Espace adhérent — interactions JS.
 *
 * SEC-17 : jamais d'innerHTML sur des données utilisateur/DB.
 * Tout contenu textuel est injecté via textContent (échappement automatique du navigateur).
 */

(function () {
    'use strict';

    // Rafraîchit le compteur de notifications non lues via l'API JSON.
    function refreshCompteurNonLues() {
        var url = '/espace-adherent/notifications/non-lues';

        fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    return;
                }
                return response.json();
            })
            .then(function (data) {
                if (data && typeof data.non_lues !== 'undefined') {
                    var el = document.getElementById('compteurNonLues');
                    if (el) {
                        // textContent uniquement : pas d'innerHTML sur donnée externe.
                        el.textContent = data.non_lues;
                    }
                }
            })
            .catch(function () {
                // En silence : le compteur n'est pas critique.
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        refreshCompteurNonLues();

        // Rafraîchissement périodique du compteur (toutes les 60 s).
        setInterval(refreshCompteurNonLues, 60000);

        // Confirmations sur les actions destructrices (annulation réservation, prolongation).
        var forms = document.querySelectorAll('form[data-confirm]');
        forms.forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (!confirm(form.dataset.confirm)) {
                    e.preventDefault();
                }
            });
        });
    });
})();
