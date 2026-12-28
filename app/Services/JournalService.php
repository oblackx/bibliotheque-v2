<?php

namespace App\Services;

use App\Models\JournalActivite;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Journal d'activité de l'application (RM17, SEC-20, SEC-21, F-JRN-01).
 *
 * Rôle : unique point d'écriture de la table journal_activites, appelé par les services
 * (jamais directement par les vues ni les contrôleurs).
 *
 * - L'acteur est résolu depuis la session (garde personnel ou adherent) ;
 *   pour une tâche planifiée, user_id et adherent_id sont tous deux NULL (acteur = Planificateur).
 * - Le journal est append-only : le modèle interdit déjà toute mise à jour/suppression.
 * - Le journal ne contient jamais de mot de passe (SEC-20).
 */
class JournalService
{
    /**
     * Enregistre une opération dans le journal.
     *
     * @param  array{cle?: mixed} $details  Détails de l'opération (jamais de mot de passe)
     */
    public function enregistrer(string $action, array $details = [], ?string $tableCible = null, ?int $cibleId = null): JournalActivite
    {
        $userId = null;
        $adherentId = null;

        if (Auth::guard('personnel')->check()) {
            $userId = Auth::guard('personnel')->user()->id; // clé primaire (users.id), pas l'e-mail
        } elseif (Auth::guard('adherent')->check()) {
            $adherentId = Auth::guard('adherent')->user()->id;
        }

        unset($details['password'], $details['mot_de_passe']);

        return JournalActivite::create([
            'user_id' => $userId,
            'adherent_id' => $adherentId,
            'action' => $action,
            'table_cible' => $tableCible,
            'cible_id' => $cibleId,
            'details' => $details,
            'adresse_ip' => Request::ip(),
        ]);
    }

    /**
     * Liste filtrée du journal pour l'administrateur (F-JRN-02).
     */
    public function liste(?string $utilisateur = null, ?string $action = null, ?string $debut = null, ?string $fin = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = JournalActivite::query()->with(['user', 'adherent'])->orderByDesc('created_at');

        if ($utilisateur !== null && $utilisateur !== '') {
            $query->where(function ($q) use ($utilisateur) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$utilisateur}%"))
                    ->orWhereHas('adherent', fn ($a) => $a->where('nom', 'like', "%{$utilisateur}%"));
            });
        }

        if ($action !== null && $action !== '') {
            $query->where('action', $action);
        }

        if ($debut !== null && $debut !== '') {
            $query->whereDate('created_at', '>=', $debut);
        }

        if ($fin !== null && $fin !== '') {
            $query->whereDate('created_at', '<=', $fin);
        }

        return $query->get();
    }
}
