<?php

namespace App\Http\Controllers;

use App\Models\Emprunt;
use App\Models\Livre;
use App\Models\Adherent;
use App\Models\Reservation;
use App\Models\Sanction;
use App\Models\Exemplaire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tableau de bord, graphiques et export.
 * Indicateurs + graphiques Chart.js avec filtres période/catégorie.
 * Export CSV natif filtrable.
 */
class StatistiqueController extends Controller
{
    public function index(Request $request)
    {
        $dateDebut = $request->date('debut') ?? now()->subMonths(3)->startOfMonth();
        $dateFin = $request->date('fin') ?? now()->endOfMonth();
        $categories = \App\Models\Categorie::orderBy('nom')->get();

        $indicateurs = [
            'nb_livres' => Livre::count(),
            'nb_exemplaires' => Exemplaire::count(),
            'nb_adherents' => Adherent::count(),
            'nb_emprunts_en_cours' => Emprunt::where('statut', 'en_cours')->count(),
            'nb_emprunts_en_retard' => Emprunt::enRetard()->count(),
            'nb_reservations_en_attente' => Reservation::where('statut', 'en_attente')->count(),
            'nb_sanctions_actives' => Sanction::where('type', 'exclusion')
                ->where('levee', false)
                ->where(function ($q) {
                    $q->whereNull('date_fin')->orWhere('date_fin', '>=', today());
                })->count(),
            'nb_emprunts_periode' => Emprunt::whereBetween('date_emprunt', [$dateDebut, $dateFin])->count(),
        ];

        $empruntsParMois = Emprunt::select(
            DB::raw("strftime('%Y-%m', date_emprunt) as mois"),
            DB::raw('count(*) as total')
        )
            ->whereBetween('date_emprunt', [$dateDebut, $dateFin])
            ->groupBy('mois')
            ->orderBy('mois')
            ->get();

        $topLivres = DB::table('livres')
            ->leftJoin('categories', 'livres.categorie_id', '=', 'categories.id')
            ->select('livres.titre', 'categories.nom as categorie_nom', DB::raw('(SELECT COUNT(*) FROM emprunts e JOIN exemplaires ex ON e.exemplaire_id = ex.id WHERE ex.livre_id = livres.id) as emprunts_count'))
            ->orderByDesc('emprunts_count')
            ->limit(8)
            ->get();

        $exemplairesParStatut = Exemplaire::select('statut', DB::raw('count(*) as total'))
            ->groupBy('statut')->get();

        $sanctionsParType = Sanction::select('type', DB::raw('count(*) as total'))
            ->groupBy('type')->get();

        return view('statistiques.index', compact(
            'indicateurs', 'empruntsParMois', 'topLivres',
            'exemplairesParStatut', 'sanctionsParType', 'dateDebut', 'dateFin', 'categories'
        ));
    }

    public function graphiqueEmpruntsParMois(Request $request)
    {
        $dateDebut = $request->date('debut', now()->subMonths(6)->startOfMonth());
        $dateFin = $request->date('fin', now()->endOfMonth());

        $data = Emprunt::select(
            DB::raw("strftime('%Y-%m', date_emprunt) as mois"),
            DB::raw('count(*) as total')
        )
            ->whereBetween('date_emprunt', [$dateDebut, $dateFin])
            ->groupBy('mois')
            ->orderBy('mois')
            ->get();

        return response()->json([
            'labels' => $data->pluck('mois'),
            'datasets' => [[
                'label' => 'Emprunts par mois',
                'data' => $data->pluck('total'),
            ]],
        ]);
    }

    public function exportCsv(Request $request)
    {
        $dateDebut = $request->date('debut');
        $dateFin = $request->date('fin');
        $categorie = $request->string('categorie');
        $statut = $request->string('statut');

        $query = Emprunt::with(['adherent', 'exemplaire.livre']);

        if ($dateDebut) {
            $query->where('date_emprunt', '>=', $dateDebut);
        }
        if ($dateFin) {
            $query->where('date_emprunt', '<=', $dateFin);
        }
        if ($categorie) {
            $query->whereHas('exemplaire.livre.categorie', fn ($q) => $q->where('nom', $categorie));
        }
        if ($statut) {
            $query->where('statut', $statut);
        }

        $emprunts = $query->orderByDesc('date_emprunt')->get();

        $nomFichier = 'emprunts-' . now()->format('Ymd-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nomFichier . '"',
        ];

        $callback = function () use ($emprunts) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 pour ouverture correcte dans Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID', 'Adherent', 'Livre', 'Exemplaire', 'Date emprunt',
                'Date retour prevue', 'Date retour effective', 'Statut',
                'Prolongations', 'Prete par',
            ], ';');

            foreach ($emprunts as $e) {
                // Neutralisation des formules : tout champ commençant par =, +, - ou @
                // est préfixé d'une tabulation pour éviter l'exécution de formule (SEC-22 / injection CSV).
                $adherent = $this->neutraliserFormule("{$e->adherent->prenom} {$e->adherent->nom}");
                $livre = $this->neutraliserFormule(optional($e->exemplaire->livre)->titre ?? '');
                $codeBarre = $this->neutraliserFormule($e->exemplaire->code_barre ?? '');

                fputcsv($handle, [
                    $e->id,
                    $adherent,
                    $livre,
                    $codeBarre,
                    $e->date_emprunt?->format('Y-m-d H:i') ?? '',
                    $e->date_retour_prevue?->format('Y-m-d') ?? '',
                    $e->date_retour_effective?->format('Y-m-d H:i') ?? '',
                    $e->statut,
                    $e->nb_prolongations,
                    $e->pret_par,
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Neutralise une éventuelle formule CSV (SEC-22).
     */
    protected function neutraliserFormule(string $valeur): string
    {
        if (preg_match('/^[=+\-@\t]/', $valeur)) {
            return "\t" . $valeur;
        }
        return $valeur;
    }
}
