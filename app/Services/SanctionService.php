<?php

namespace App\Services;

use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Parametre;
use App\Models\Sanction;
use App\Models\User;

/**
 * Gestion des sanctions (F-SAN-01 à F-SAN-06, RM9, RM10, RM11, RM12).
 *
 * - Avertissement : retard de 1 à 7 jours, pas d'exclusion.
 * - Exclusion : retard de plus de 7 jours ou perte d'exemplaire, durée paramétrable (15 jours par défaut).
 * - Levée : manuelle, par le bibliothécaire ou l'administrateur, avec motif, date et agent.
 */
class SanctionService
{
    /**
     * Enregistre un avertissement lié à un emprunt (retard léger, RM9).
     * Une seule fois par emprunt (contrainte unique(emprunt_id, type)).
     */
    public function appliquerAvertissement(Emprunt $emprunt): Sanction
    {
        $existante = $emprunt->sanction()->where('type', 'avertissement')->first();

        if ($existante) {
            return $existante;
        }

        return Sanction::create([
            'adherent_id' => $emprunt->adherent_id,
            'emprunt_id' => $emprunt->id,
            'type' => 'avertissement',
            'date_debut' => today(),
            'date_fin' => null,
            'motif' => 'Retard de restitution de 1 à 7 jours (RM9).',
            'levee' => false,
        ]);
    }

    /**
     * Crée une exclusion pour un adhérent (retard grave RM10 ou perte RM11).
     * La durée est comptée à partir de date_debut (date de restitution ou de déclaration).
     */
    public function appliquerExclusion(Adherent $adherent, string $motif, ?Emprunt $emprunt = null, ?User $agent = null): Sanction
    {
        $duree = (int) Parametre::get('duree_exclusion_jours', 15); // RM10 / RM11

        return Sanction::create([
            'adherent_id' => $adherent->id,
            'emprunt_id' => $emprunt?->id,
            'type' => 'exclusion',
            'date_debut' => today(),
            'date_fin' => today()->addDays($duree),
            'motif' => $motif,
            'levee' => false,
            'levee_par' => $agent?->id,
        ]);
    }

    /**
     * Leve une sanction (F-SAN-05). Le motif est obligatoire (pas d'affectation de masse
     * du champ `levee` depuis un formulaire : SEC-14).
     *
     * @throws \App\Exceptions\RegleMetierException si le motif est vide
     */
    public function lever(Sanction $sanction, User $agent, string $motif): void
    {
        if (trim($motif) === '') {
            throw new \App\Exceptions\RegleMetierException('Le motif de levée est obligatoire.');
        }

        $sanction->update([
            'levee' => true,
            'date_levee' => now(),
            'motif_levee' => $motif,
            'levee_par' => $agent->id,
        ]);
    }

    /**
     * Indique si l'adhérent est actuellement exclu (une exclusion non levée
     * dont la date de fin est dans le futur ou aujourd'hui).
     */
    public function estExclue(Adherent $adherent): bool
    {
        return $adherent->estExclu();
    }

    /**
     * Retourne les exclusions actives d'un adhérent.
     */
    public function actives(Adherent $adherent): \Illuminate\Database\Eloquent\Collection
    {
        return $adherent->sanctions()
            ->where('type', 'exclusion')
            ->where('levee', false)
            ->where(function ($q) {
                $q->whereNull('date_fin')->orWhere('date_fin', '>=', today());
            })
            ->get();
    }
}
