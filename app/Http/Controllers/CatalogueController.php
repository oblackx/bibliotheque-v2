<?php

namespace App\Http\Controllers;

use App\Models\Livre;
use App\Models\Exemplaire;
use App\Models\Reservation;
use App\Models\Adherent;
use App\Services\ReservationService;
use App\Exceptions\RegleMetierException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Catalogue public de la bibliothèque (recherche, détail, réservation).
 * Accessible aux adhérents connectés.
 */
class CatalogueController extends Controller
{
    public function index(Request $request)
    {
        $query = Livre::with(['categorie', 'auteurs', 'exemplaires']);

        if ($search = $request->string('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('titre', 'like', "%{$search}%")
                  ->orWhere('isbn', 'like', "%{$search}%")
                  ->orWhere('cote', 'like', "%{$search}%");
            });
        }

        if ($categorie = $request->string('categorie')) {
            $query->whereHas('categorie', fn ($q) => $q->where('nom', $categorie));
        }

        $livres = $query->paginate(12)->appends(request()->query());
        $categories = \App\Models\Categorie::orderBy('nom')->get();

        return view('catalogue.index', compact('livres', 'categories', 'search'));
    }

    public function show(Livre $livre)
    {
        $livre->load(['categorie', 'auteurs', 'exemplaires.empruntEnCours']);
        $exemplaireDisponible = $livre->exemplaireDisponible();
        $reservationExistante = null;

        if (Auth::guard('adherent')->check()) {
            $adherent = Auth::guard('adherent')->user();
            $reservationExistante = $livre->reservations()
                ->where('adherent_id', $adherent->id)
                ->whereIn('statut', ['en_attente', 'notifiee'])
                ->first();
        }

        return view('catalogue.show', compact('livre', 'exemplaireDisponible', 'reservationExistante'));
    }

    public function reserver(Request $request, Livre $livre)
    {
        if (! Auth::guard('adherent')->check()) {
            return response()->view('errors.403', [], 403);
        }

        $adherent = Auth::guard('adherent')->user();

        try {
            (new ReservationService())->reserver($adherent, $livre->id);

            return redirect()
                ->route('catalogue.show', $livre)
                ->with('successMsg', 'Réservation enregistrée avec succès.');
        } catch (RegleMetierException $e) {
            return back()
                ->withInput()
                ->with('errorMsg', $e->getMessage());
        }
    }
}
