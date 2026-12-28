<?php

namespace App\Services;

use App\Models\Notification;

/**
 * Notifications internes destinées aux adhérents (F-ESP-03, F-SAN-02, F-RES-03).
 *
 * Les notifications sont créées par les services (prêt, retour en retard, exclusion,
 * exemplaire disponible, expiration de réservation) et consultées depuis l'espace adhérent.
 */
class NotificationService
{
    /**
     * Crée une notification non lue pour un adhérent.
     */
    public function creer(int $adherentId, string $type, string $message): Notification
    {
        return Notification::create([
            'adherent_id' => $adherentId,
            'type' => $type,
            'message' => $message,
            'lue' => false,
        ]);
    }

    /**
     * Nombre de notifications non lues d'un adhérent (compteur du menu, SEC-17).
     */
    public function compterNonLues(int $adherentId): int
    {
        return Notification::where('adherent_id', $adherentId)
            ->where('lue', false)
            ->count();
    }

    /**
     * Marque une notification comme lue. Seul le propriétaire peut le faire (SEC-11).
     */
    public function marquerLue(int $notificationId, int $adherentId): bool
    {
        return Notification::where('id', $notificationId)
            ->where('adherent_id', $adherentId)
            ->update(['lue' => true]) > 0;
    }

    /**
     * Marque toutes les notifications d'un adhérent comme lues.
     */
    public function marquerToutesLues(int $adherentId): int
    {
        return Notification::where('adherent_id', $adherentId)
            ->where('lue', false)
            ->update(['lue' => true]);
    }
}
