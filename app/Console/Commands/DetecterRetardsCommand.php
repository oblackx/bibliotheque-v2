<?php

namespace App\Console\Commands;

use App\Models\Emprunt;
use App\Models\Parametre;
use App\Models\Sanction;
use App\Services\EmpruntService;
use App\Services\JournalService;
use App\Services\NotificationService;
use App\Services\SanctionService;
use Illuminate\Console\Command;

/**
 * Détection quotidienne des emprunts en retard par le planificateur (F-SAN-01).
 *
 * - Retard léger (1 à 7 jours, RM9) : avertissement + notification, pas d'exclusion.
 * - Retard grave (plus de 7 jours, RM10) : exclusion de duree_exclusion_jours jours,
 *   comptée à partir de la date du jour (constat du planificateur).
 *
 * Cette tâche est protégée contre les exécutions en double par withoutOverlapping().
 */
class DetecterRetardsCommand extends Command
{
    protected $signature = 'biblio:detecter-retards';

    protected $description = 'Détecte les emprunts en retard et applique les sanctions (quotidien, F-SAN-01 à F-SAN-03).';

    public function handle(): int
    {
        $seuil = (int) Parametre::get('seuil_retard_leger_jours', 7); // RM9
        $dureeExclusion = (int) Parametre::get('duree_exclusion_jours', 15); // RM10

        $sanctionService = new SanctionService();
        $notificationService = new NotificationService();
        $journalService = new JournalService();

        $nbAvertissements = 0;
        $nbExclusions = 0;

        foreach (Emprunt::enRetard()->get() as $emprunt) {
            $emprunt->load('adherent', 'exemplaire.livre');
            $adherent = $emprunt->adherent;
            $jours = $emprunt->joursDeRetard();

            if ($jours >= 1 && $jours <= $seuil) {
                // Retard léger : un seul avertissement par emprunt (RM9)
                if (! $emprunt->sanction()->where('type', 'avertissement')->exists()) {
                    $sanctionService->appliquerAvertissement($emprunt);
                    $notificationService->creer($adherent->id, 'retard',
                        'Retard de '.$jours.' jour(s) sur le retour de « '
                        .optional($emprunt->exemplaire->livre)->titre.' ».');
                    $journalService->enregistrer('avertissement', [
                        'adherent' => $adherent->numero_adherent.' - '.$adherent->nom.' '.$adherent->prenom,
                        'exemplaire' => optional($emprunt->exemplaire)->code_barre,
                        'jours_retard' => $jours,
                    ], 'emprunts', $emprunt->id);
                    $nbAvertissements++;
                }
            } elseif ($jours > $seuil && ! $sanctionService->estExclue($adherent)) {
                // Retard grave : exclusion (RM10, RM13)
                $sanctionService->appliquerExclusion($adherent,
                    'Retard de restitution de plus de '.$seuil.' jour(s) constaté le '.today()->format('d/m/Y').' (RM10).',
                    $emprunt);
                $notificationService->creer($adherent->id, 'exclusion',
                    'Une exclusion de '.$dureeExclusion.' jours a été prononcée pour retard grave (retard de '.$jours.' jours).');
                $journalService->enregistrer('exclusion', [
                    'adherent' => $adherent->numero_adherent.' - '.$adherent->nom.' '.$adherent->prenom,
                    'exemplaire' => optional($emprunt->exemplaire)->code_barre,
                    'jours_retard' => $jours,
                    'duree_exclusion_jours' => $dureeExclusion,
                ], 'emprunts', $emprunt->id);
                $nbExclusions++;
            }
        }

        $this->info("Détection des retards terminée : {$nbAvertissements} avertissement(s), {$nbExclusions} exclusion(s).");

        return self::SUCCESS;
    }
}
