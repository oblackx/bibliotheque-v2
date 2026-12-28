<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

/**
 * Expiration horaire des réservations non retirées dans le délai (F-RES-03).
 *
 * Passé le date_limite_retrait, la réservation passe expiree, le suivant de la
 * file est notifié, et l'exemplaire redevient disponible s'il n'y a pas de suivant.
 *
 * Cette tâche est protégée contre les exécutions en double par withoutOverlapping().
 */
class ExpirerReservationsCommand extends Command
{
    protected $signature = 'biblio:expirer-reservations';

    protected $description = 'Expire les réservations non retirées dans le délai et fait monter la file d\'attente (horaire, F-RES-03).';

    public function handle(): int
    {
        (new ReservationService())->expirerReservations();

        $this->info('Expiration des réservations terminée.');

        return self::SUCCESS;
    }
}
