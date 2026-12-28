<?php

namespace App\Services;

use App\Models\Adherent;
use App\Models\Exemplaire;
use App\Models\Livre;
use App\Models\Parametre;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

/**
 * Gestion du cycle de vie des réservations (F-RES-01 à F-RES-05, RM7, RM8, RM16).
 *
 * - Une réservation est mise en file d'attente (rang) quand aucun exemplaire n'est disponible.
 * - Dès qu'un exemplaire est disponible, il est mis de côté pour le premier de la file
 *   qui est notifié (date_limite_retrait = 48 heures par défaut, RM8).
 * - Une réservation non retirée dans le délai expire et le suivant est notifié (F-RES-03).
 */
class ReservationService
{
    /** Statuts considérés comme "actifs" pour une réservation. */
    private const STATUTS_ACTIFS = ['en_attente', 'notifiee'];

    /**
     * Crée une réservation pour un adhérent sur un ouvrage (F-RES-01, F-RES-05).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function reserver(Adherent $adherent, int $livreId): Reservation
    {
        return DB::transaction(function () use ($adherent, $livreId) {
            if (! $adherent->peutReserver()) {
                throw new \App\Exceptions\RegleMetierException(
                    'Vous ne pouvez pas réserver : compte inactif ou exclusion en cours (RM1/RM12).'
                );
            }

            $livre = Livre::findOrFail($livreId);

            // F-RES-05 : une seule réservation active par ouvrage et par adhérent
            if ($livre->reservations()->where('adherent_id', $adherent->id)
                    ->whereIn('statut', self::STATUTS_ACTIFS)->exists()) {
                throw new \App\Exceptions\RegleMetierException(
                    'Vous avez déjà une réservation active sur cet ouvrage.'
                );
            }

            $exemplaire = $livre->exemplaires()->disponibles()->first();

            if ($exemplaire) {
                // Mise de côté immédiate et notification au premier de la file (RM7, RM8)
                $exemplaire->update(['statut' => 'reserve']);

                $delai = (int) Parametre::get('delai_retrait_heures', 48); // RM8 : 48 heures

                $reservation = Reservation::create([
                    'adherent_id' => $adherent->id,
                    'livre_id' => $livre->id,
                    'exemplaire_id' => $exemplaire->id,
                    'date_reservation' => now(),
                    'rang' => 1,
                    'statut' => 'notifiee',
                    'date_notification' => now(),
                    'date_limite_retrait' => now()->addHours($delai),
                ]);

                (new NotificationService())->creer($adherent->id, 'disponible',
                    'Votre réservation sur « '.$livre->titre.' » est prête. L’exemplaire est mis de côté jusqu’au '
                    .$reservation->date_limite_retrait->format('d/m/Y \à H:i').'.');

                return $reservation;
            }

            // Aucun exemplaire disponible : mise en file d'attente avec rang (RM14/RM16)
            $rang = (int) $livre->reservations()->where('statut', 'en_attente')->max('rang');
            $rang = $rang > 0 ? $rang + 1 : 1;

            return Reservation::create([
                'adherent_id' => $adherent->id,
                'livre_id' => $livre->id,
                'exemplaire_id' => null,
                'date_reservation' => now(),
                'rang' => $rang,
                'statut' => 'en_attente',
                'date_notification' => null,
                'date_limite_retrait' => null,
            ]);
        });
    }

    /**
     * Annule une réservation (F-RES-04). Seul le propriétaire peut annuler (SEC-11).
     *
     * @throws \App\Exceptions\RegleMetierException
     */
    public function annuler(Reservation $reservation, Adherent $adherent): void
    {
        if ($reservation->adherent_id !== $adherent->id) {
            throw new \App\Exceptions\RegleMetierException(
                'Vous ne pouvez annuler que vos propres réservations (SEC-11).'
            );
        }

        if (! in_array($reservation->statut, self::STATUTS_ACTIFS, true)) {
            throw new \App\Exceptions\RegleMetierException(
                'Cette réservation ne peut plus être annulée.'
            );
        }

        $reservation->update(['statut' => 'annulee']);

        // Libère l'exemplaire mis de côté et fait monter le suivant de la file s'il y en a un
        $exemplaire = $reservation->exemplaire;
        if ($exemplaire) {
            $this->traiterSuiteRetour($exemplaire->fresh());
        }
    }

    /**
     * Confirme le retrait au guichet : la réservation passe honorée et le prêt de type
     * "reservation" est créé via EmpruntService (F-PRT-02, RM4).
     */
    public function confirmerRetrait(Reservation $reservation, User $agent, bool $adherentPresent): void
    {
        (new EmpruntService())->emprunterDepuisReservation($reservation, $agent, $adherentPresent);
    }

    /**
     * Traite la suite de la file d'attente après un retour ou une expiration (séquence 2 du cahier).
     * Passe l'exemplaire au suivant (en_attente, rang le plus faible) ou le rend disponible.
     */
    public function traiterSuiteRetour(?Exemplaire $exemplaire): void
    {
        if (! $exemplaire) {
            return;
        }

        $livre = $exemplaire->livre;

        $suivant = $livre->reservations()->where('statut', 'en_attente')
            ->orderBy('rang', 'asc')
            ->first();

        if ($suivant) {
            $delai = (int) Parametre::get('delai_retrait_heures', 48); // RM8

            $suivant->update([
                'statut' => 'notifiee',
                'exemplaire_id' => $exemplaire->id,
                'date_notification' => now(),
                'date_limite_retrait' => now()->addHours($delai),
            ]);

            $exemplaire->update(['statut' => 'reserve']);

            (new NotificationService())->creer($suivant->adherent_id, 'disponible',
                'Votre réservation sur « '.$livre->titre.' » passe en tête de file. L’exemplaire est mis de côté jusqu’au '
                .$suivant->date_limite_retrait->format('d/m/Y \à H:i').'.');
        } else {
            $exemplaire->update(['statut' => 'disponible']);
        }
    }

    /**
     * Tâche horaire du planificateur : expire les réservations non retirées dans le délai
     * et notifie le suivant de la file (F-RES-03).
     */
    public function expirerReservations(): void
    {
        Reservation::where('statut', 'notifiee')
            ->where('date_limite_retrait', '<', now())
            ->get()
            ->each(function (Reservation $reservation) {
                $reservation->update(['statut' => 'expiree']);

                (new NotificationService())->creer($reservation->adherent_id, 'expiration',
                    'Votre réservation sur « '.$reservation->livre->titre.' » a expiré : le délai de retrait est dépassé.');

                // Le suivant de la file est notifié ; sinon l'exemplaire redevient disponible.
                $exemplaire = $reservation->exemplaire;
                if ($exemplaire) {
                    $this->traiterSuiteRetour($exemplaire->fresh());
                }
            });
    }
}
