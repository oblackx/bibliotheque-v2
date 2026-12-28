<?php

namespace App\Http\Controllers;

use App\Models\JournalActivite;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Journal d'activité : LECTURE SEULE (RM17, SEC-21).
 * Réservé administrateur. Filtres : utilisateur, action, période.
 * Aucune écriture via HTTP (suppression de la route POST /journal).
 */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        $query = JournalActivite::with('user', 'adherent');

        // Filtre utilisateur
        if ($userId = $request->string('utilisateur')) {
            $query->where('user_id', $userId);
        }

        // Filtre action
        if ($action = $request->string('action')) {
            $query->where('action', 'like', "%{$action}%");
        }

        // Filtre période
        if ($dateDebut = $request->date('date_debut')) {
            $query->whereDate('created_at', '>=', $dateDebut);
        }
        if ($dateFin = $request->date('date_fin')) {
            $query->whereDate('created_at', '<=', $dateFin);
        }

        $journal = $query->latest()->paginate(25)->appends(request()->query());
        $utilisateurs = User::orderBy('name')->get();
        $actions = JournalActivite::distinct()->pluck('action');

        return view('journal.index', compact('journal', 'utilisateurs', 'actions'));
    }
}
