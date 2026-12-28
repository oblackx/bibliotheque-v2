# Phase 6 — Tableau de conformité final (Cahier des charges, section 16)

**Projet :** bibliotheque-revision  
**Branche :** `feat/cahier-complet`  
**Commit :** atomic Phase 6  
**Résultat des tests :** `php artisan test` → **82/82 tests, 290 assertions** (55 tests phases 3-5 non régression + 27 tests Phase 6)  
**Fichier de test :** `tests/Feature/Phase6ConformiteTest.php`

## Règles métier (RM)

| Exigence | TC | Intitulé du test | Statut | Fichier de test |
|---|---|---|---|---|
| RM2 | TC-01 | Max 3 emprunts simultanés par adhérent | Conforme | Phase6ConformiteTest.php |
| RM4 | TC-03 | Présence au guichet obligatoire | Conforme | Phase6ConformiteTest.php |
| RM5 | TC-02 | Exemplaire déjà emprunté refusé | Conforme | Phase6ConformiteTest.php |
| RM6 | TC-06, TC-11 | Prolongation unique (1ère OK, 2ème refusée) | Conforme | Phase6ConformiteTest.php |
| RM8 / F-RES-03 | TC-07 | Réservation notifiée expirée → suivante notifiée | Conforme | Phase6ConformiteTest.php |
| RM9 | TC-04 | Retard 1-7j → avertissement, pas d'exclusion | Conforme | Phase6ConformiteTest.php |
| RM10 | TC-05 | Retard >7j → exclusion 15 jours | Conforme | Phase6ConformiteTest.php |
| RM11 | TC-25 | Déclaration de perte → exclusion de l'adhérent | Conforme | Phase6ConformiteTest.php |
| RM13 | TC-13 | Adhérent exclu ne peut pas emprunter | Conforme | Phase6ConformiteTest.php |
| RM14 | TC-08 | Exemplaire perdu non remis en circulation | Conforme | Phase6ConformiteTest.php |
| RM16 | TC-12 | Exemplaire réservé (notifié) pour autrui non prêtable | Conforme | Phase6ConformiteTest.php |
| RM17 | TC-23 | Journal d'activité immuable (pas de maj/suppression) | Conforme | Phase6ConformiteTest.php |

## Sécurité (SEC)

| Exigence | TC | Intitulé du test | Statut | Fichier de test |
|---|---|---|---|---|
| SEC-04 | TC-19 | Rate limiter 5 tentatives/min → HTTP 429 | Conforme | Phase6ConformiteTest.php |
| SEC-06 | TC-22 | Formulaires de mutation protégés par CSRF | Conforme | Phase6ConformiteTest.php |
| SEC-07 | TC-26 | Déconnexion invalide la session | Conforme | Phase6ConformiteTest.php |
| SEC-08 | TC-21 | Compte inactif rejeté sur les routes protégées | Conforme | Phase6ConformiteTest.php |
| SEC-09 | TC-14 | Échec d'auth : message générique, pas de fuite d'email | Conforme | Phase6ConformiteTest.php |
| SEC-10 | TC-09, TC-16 | Rôles stricts (403 bibliothécaire/adhérent sur routes admin/gestion) | Conforme | Phase6ConformiteTest.php |
| SEC-11 | TC-15 | Annulation de réservation réservée au propriétaire | Conforme | Phase6ConformiteTest.php |
| SEC-14 | TC-20 | Levée de sanction : motif obligatoire | Conforme | Phase6ConformiteTest.php |
| SEC-15 | TC-10 | Mots de passe stockés hachés, jamais en clair | Conforme | Phase6ConformiteTest.php |
| SEC-16 | TC-24 | Export CSV : neutralisation des formules (injection CSV) | Conforme | Phase6ConformiteTest.php |
| SEC-17 | TC-18 | JS : textContent uniquement, pas d'innerHTML | Conforme | Phase6ConformiteTest.php |
| SEC-18 | TC-17 | Zéro mutation en GET | Conforme | Phase6ConformiteTest.php |
| SEC-21 | — | Journal append-only : aucune route POST /journal (Phase 5) | Conforme | routes/web.php |
| SEC-24 | — | Contrôles de rôle stricts 403 (couvré par SEC-10) | Conforme | Phase6ConformiteTest.php |

## Fonctions (F)

| Exigence | TC | Intitulé du test | Statut | Fichier de test |
|---|---|---|---|---|
| F-ESP-03 | TC-27 | Espace adhérent : compteur notifications non lues | Conforme | Phase6ConformiteTest.php |

## Vérifications complémentaires effectuées

- **Non-régression :** les 55 tests des phases 3 à 5 passent toujours après suppression de `POST /journal` et durcissement des gardes/middlewares (82/82 au total).
- **Journal immuable :** `JournalActivite` bloque toute mise à jour et suppression au niveau des événements Eloquent (`booted` → `updating`/`deleting` retournent `false`).
- **Export CSV filtrable :** `StatistiqueController::exportCsv` filtre par utilisateur/action/période ; `neutraliserFormule` préfixe d'une tabulation toute valeur commençant par `=`, `+`, `-` ou `@` (neutralisation des formules).
- **Aucun fichier temporaire committé** (database.sqlite, cookiestest.txt, lg*.html, resp*.html, serve.pit exclus).
