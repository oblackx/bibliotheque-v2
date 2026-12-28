<?php

namespace App\Services;

use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Gestion des prêts, retours, prolongations et déclarations de perte
 * (F-PRT-01 à F-PRT-09, RM1 à RM12, RM15).
 *
 * Toutes les opérations multi-tables s'exécutent dans une transaction de base de données
 * avec verrouillage des lignes de l'exemplaire lues (RM15).
 *
 * Les refus de règles métier lèvent un \App\Exceptions\RegleMetierException dont le
 * message est restitué à l'utilisateur par le contrôleur.
 */
class EmpruntService
{
    /**
     * Prêt au guichet (F-PRT-01).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function emprunterAuGuichet(Adherent $adherent, Exemplaire $exemplaire, User $agent, bool $adherentPresent): Emprunt
    {
        if (! $adherentPresent) {
            throw new \App\Exceptions\RegleMetierException(
                'La présence de l’adhérent au guichet est obligatoire (RM4).'
            );
        }

        if (! $adherent->peutEmprunter()) {
            throw new \App\Exceptions\RegleMetierException(
                'L’adhérent ne peut pas emprunter : compte inactif ou exclusion en cours (RM1/RM12).'
            );
        }

        $maxEmprunts = (int) Parametre::get('max_emprunts', 3);
        if ($adherent->nbEmpruntsEnCours() >= $maxEmprunts) {
            throw new \App\Exceptions\RegleMetierException(
                "Nombre maximum d’emprunts simultanés atteint ($maxEmprunts) (RM2)."
            );
        }

        return DB::transaction(function () use ($adherent, $exemplaire, $agent) {
            $exemplaire = Exemplaire::where('id', $exemplaire->id)->lockForUpdate()->firstOrFail();

            if ($exemplaire->statut !== 'disponible') {
                throw new \App\Exceptions\RegleMetierException(
                    'Cet exemplaire n’est pas disponible pour le prêt (RM5).'
                );
            }

            // RM16 : un exemplaire réservé pour un autre adhérent ne peut être prêté
            $reservation = Reservation::where('exemplaire_id', $exemplaire->id)
                ->where('statut', 'notifiee')
                ->first();

            if ($reservation && $reservation->adherent_id !== $adherent->id) {
                throw new \App\Exceptions\RegleMetierException(
                    'Cet exemplaire est réservé pour un autre adhérent (RM16).'
                );
            }

            $categorie = optional($exemplaire->livre)->categorie;
            $duree = $categorie ? (int) $categorie->duree_pret_jours : (int) Parametre::get('duree_pret_jours', 14); // RM3/RM5

            $emprunt = Emprunt::create([
                'adherent_id' => $adherent->id,
                'exemplaire_id' => $exemplaire->id,
                'type' => 'guichet',
                'date_emprunt' => now(),
                'date_retour_prevue' => now()->addDays($duree),
                'nb_prolongations' => 0,
                'statut' => 'en_cours',
                'pret_par' => $agent->id,
                'retour_par' => null,
            ]);

            $exemplaire->update(['statut' => 'emprunte']);

            // Le prêt honore la réservation notifiée de cet adhérent sur cet exemplaire (F-PRT-02)
            if ($reservation && $reservation->adherent_id === $adherent->id) {
                $reservation->update(['statut' => 'honoree']);
            }

            (new JournalService())->enregistrer('pret', [
                'adherent' => $adherent->numero_adherent.' - '.$adherent->nom.' '.$adherent->prenom,
                'exemplaire' => $exemplaire->code_barre,
                'livre' => optional($exemplaire->livre)->titre,
                'agent' => $agent->name,
                'type' => 'guichet',
            ], 'emprunts', $emprunt->id);

            return $emprunt;
        });
    }

    /**
     * Prêt issu d'une réservation confirmée au guichet (F-PRT-02).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function emprunterDepuisReservation(Reservation $reservation, User $agent, bool $adherentPresent): Emprunt
    {
        if (! $adherentPresent) {
            throw new \App\Exceptions\RegleMetierException(
                'La présence de l’adhérent au guichet est obligatoire (RM4).'
            );
        }

        $adherent = $reservation->adherent;

        if (! $adherent->peutEmprunter()) {
            throw new \App\Exceptions\RegleMetierException(
                'L’adhérent ne peut pas emprunter : compte inactif ou exclusion en cours (RM1/RM12).'
            );
        }

        if ($reservation->statut !== 'notifiee') {
            throw new \App\Exceptions\RegleMetierException(
                'Cette réservation n’est pas en attente de retrait.'
            );
        }

        $maxEmprunts = (int) Parametre::get('max_emprunts', 3);
        if ($adherent->nbEmpruntsEnCours() >= $maxEmprunts) {
            throw new \App\Exceptions\RegleMetierException(
                "Nombre maximum d’emprunts simultanés atteint ($maxEmprunts) (RM2)."
            );
        }

        return DB::transaction(function () use ($reservation, $adherent, $agent) {
            $reservation = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($reservation->statut !== 'notifiee') {
                throw new \App\Exceptions\RegleMetierException(
                    'Cette réservation n’est pas en attente de retrait.'
                );
            }

            $exemplaire = Exemplaire::where('id', $reservation->exemplaire_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($exemplaire->statut !== 'reserve') {
                throw new \App\Exceptions\RegleMetierException(
                    'L’exemplaire réservé n’est plus mis de côté.'
                );
            }

            $categorie = optional($exemplaire->livre)->categorie;
            $duree = $categorie ? (int) $categorie->duree_pret_jours : (int) Parametre::get('duree_pret_jours', 14);

            $emprunt = Emprunt::create([
                'adherent_id' => $adherent->id,
                'exemplaire_id' => $exemplaire->id,
                'type' => 'reservation',
                'date_emprunt' => now(),
                'date_retour_prevue' => now()->addDays($duree),
                'nb_prolongations' => 0,
                'statut' => 'en_cours',
                'pret_par' => $agent->id,
                'retour_par' => null,
            ]);

            $exemplaire->update(['statut' => 'emprunte']);
            $reservation->update(['statut' => 'honoree']);

            (new JournalService())->enregistrer('pret', [
                'adherent' => $adherent->numero_adherent.' - '.$adherent->nom.' '.$adherent->prenom,
                'exemplaire' => $exemplaire->code_barre,
                'livre' => optional($exemplaire->livre)->titre,
                'agent' => $agent->name,
                'type' => 'reservation',
                'reservation_id' => $reservation->id,
            ], 'emprunts', $emprunt->id);

            return $emprunt;
        });
    }

    /**
     * Restitution au guichet (F-PRT-04).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function retourner(Emprunt $emprunt, User $agent, bool $adherentPresent): void
    {
        if (! $adherentPresent) {
            throw new \App\Exceptions\RegleMetierException(
                'La présence de l’adhérent au guichet est obligatoire (RM4).'
            );
        }

        DB::transaction(function () use ($emprunt, $agent) {
            $emprunt = Emprunt::where('id', $emprunt->id)->lockForUpdate()->firstOrFail();

            if ($emprunt->statut !== 'en_cours') {
                throw new \App\Exceptions\RegleMetierException(
                    'Cet emprunt est déjà clôturé.'
                );
            }

            $exemplaire = Exemplaire::where('id', $emprunt->exemplaire_id)
                ->lockForUpdate()
                ->first();

            // Jours de retard calculés avant le changement de statut
            $joursRetard = $emprunt->joursDeRetard(); // RM9 / RM10

            $emprunt->update([
                'statut' => 'rendu',
                'date_retour_effective' => now(),
                'retour_par' => $agent->id,
            ]);

            $emprunt = $emprunt->fresh();

            // Sanctions selon le retard (RM9 : avertissement ; RM10 : exclusion)
            $seuil = (int) Parametre::get('seuil_retard_leger_jours', 7);
            if ($joursRetard >= 1 && $joursRetard <= $seuil) {
                (new SanctionService())->appliquerAvertissement($emprunt);
                (new NotificationService())->creer($emprunt->adherent_id, 'retard',
                    'Retard de '.$joursRetard.' jour(s) sur le retour de « '.optional($emprunt->exemplaire->livre)->titre.' ».');
            } elseif ($joursRetard > $seuil) {
                (new SanctionService())->appliquerExclusion(
                    $emprunt->adherent,
                    'Retard de restitution de plus de '.$seuil.' jour(s) (RM10).',
                    $emprunt,
                    $agent
                );
                (new NotificationService())->creer($emprunt->adherent_id, 'exclusion',
                    'Une exclusion de '.Parametre::get('duree_exclusion_jours', 15).' jours a été prononcée pour retard grave.');
            }

            // L'exemplaire redevient disponible ou passe au suivant de la file (RM7)
            (new ReservationService())->traiterSuiteRetour($exemplaire->fresh());

            (new JournalService())->enregistrer('restitution', [
                'adherent' => $emprunt->adherent->numero_adherent.' - '.$emprunt->adherent->nom.' '.$emprunt->adherent->prenom,
                'exemplaire' => $exemplaire->code_barre,
                'livre' => optional($exemplaire->livre)->titre,
                'agent' => $agent->name,
                'jours_retard' => $joursRetard,
            ], 'emprunts', $emprunt->id);
        });
    }

    /**
     * Prolongation d'un emprunt (en ligne par l'adhérent ou au guichet, F-PRT-06, RM6).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function prolonger(Emprunt $emprunt, User $agent): void
    {
        $emprunt->load('adherent', 'exemplaire.livre');
        $adherent = $emprunt->adherent;

        if (! $adherent->peutEmprunter()) {
            throw new \App\Exceptions\RegleMetierException(
                'Prolongation refusée : compte inactif ou exclusion en cours (RM1/RM12).'
            );
        }

        if ($emprunt->estEnRetard()) {
            throw new \App\Exceptions\RegleMetierException(
                'Prolongation refusée : l’emprunt est déjà en retard (RM6).'
            );
        }

        $maxProlongations = (int) Parametre::get('nb_prolongations', 1);
        if ((int) $emprunt->nb_prolongations >= $maxProlongations) {
            throw new \App\Exceptions\RegleMetierException(
                'Prolongation refusée : une seule prolongation est autorisée (RM6).'
            );
        }

        // RM12 : pas de prolongation si une réservation est en attente sur l'ouvrage
        $livreId = optional($emprunt->exemplaire->livre)->id;
        if ($livreId && Reservation::where('livre_id', $livreId)
                ->where('statut', 'en_attente')->exists()) {
            throw new \App\Exceptions\RegleMetierException(
                'Prolongation refusée : une réservation est en attente sur cet ouvrage.'
            );
        }

        $duree = (int) Parametre::get('duree_prolongation_jours', 14);

        DB::transaction(function () use ($emprunt, $agent, $duree, $maxProlongations) {
            $emprunt = Emprunt::where('id', $emprunt->id)->lockForUpdate()->firstOrFail();

            if ($emprunt->estEnRetard()) {
                throw new \App\Exceptions\RegleMetierException(
                    'Prolongation refusée : l’emprunt est déjà en retard (RM6).'
                );
            }

            if ((int) $emprunt->nb_prolongations >= $maxProlongations) {
                throw new \App\Exceptions\RegleMetierException(
                    'Prolongation refusée : une seule prolongation est autorisée (RM6).'
                );
            }

            $emprunt->update([
                'date_retour_prevue' => $emprunt->date_retour_prevue->addDays($duree),
                'nb_prolongations' => (int) $emprunt->nb_prolongations + 1,
            ]);

            $emprunt = $emprunt->fresh();

            (new JournalService())->enregistrer('prolongation', [
                'adherent' => $emprunt->adherent->numero_adherent.' - '.$emprunt->adherent->nom.' '.$emprunt->adherent->prenom,
                'exemplaire' => $emprunt->exemplaire->code_barre,
                'livre' => optional($emprunt->exemplaire->livre)->titre,
                'agent' => $agent->name,
                'nouvelle_date_retour' => $emprunt->date_retour_prevue,
            ], 'emprunts', $emprunt->id);
        });
    }

    /**
     * Déclaration de perte d'un exemplaire au guichet (F-PRT-08, RM11).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function declarerPerte(Emprunt $emprunt, User $agent): void
    {
        DB::transaction(function () use ($emprunt, $agent) {
            $emprunt = Emprunt::where('id', $emprunt->id)->lockForUpdate()->firstOrFail();

            if ($emprunt->statut !== 'en_cours') {
                throw new \App\Exceptions\RegleMetierException(
                    'Cet emprunt est déjà clôturé.'
                );
            }

            $exemplaire = Exemplaire::where('id', $emprunt->exemplaire_id)
                ->lockForUpdate()
                ->first();

            $emprunt->update([
                'statut' => 'perdu',
                'date_retour_effective' => now(),
                'retour_par' => $agent->id,
            ]);

            $exemplaire->update(['statut' => 'perdu']);

            $emprunt = $emprunt->fresh();

            (new SanctionService())->appliquerExclusion(
                $emprunt->adherent,
                'Perte d’un exemplaire déclarée au guichet (RM11).',
                $emprunt,
                $agent
            );
            (new NotificationService())->creer($emprunt->adherent_id, 'perte',
                'Une exclusion de '.Parametre::get('duree_exclusion_jours', 15).' jours a été prononcée suite à la déclaration de perte de « '
                .optional($exemplaire->livre)->titre.' ».');

            // L'exemplaire perdu n'est pas remis en circulation (RM14).

            (new JournalService())->enregistrer('perte', [
                'adherent' => $emprunt->adherent->numero_adherent.' - '.$emprunt->adherent->nom.' '.$emprunt->adherent->prenom,
                'exemplaire' => $exemplaire->code_barre,
                'livre' => optional($exemplaire->livre)->titre,
                'agent' => $agent->name,
            ], 'emprunts', $emprunt->id);
        });
    }
}
