<?php

namespace App\Http\Controllers;

use App\Models\Adherent;
use App\Models\Livre;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use App\Services\EmpruntService;
use App\Exceptions\RegleMetierException;
use Illuminate\Http\Request;

/**
 * Gestion des réservations (F-RES-01 à F-RES-05).
 * Utilise ReservationService (file d'attente, rang, expiration) et restitue
 * les refus de règles métier à l'utilisateur.
 */
class ReservationController extends Controller
{
    public function index()
    {
        $reservations = Reservation::with(['adherent', 'livre', 'exemplaire'])->latest()->get();
        return view('reservations.index', compact('reservations'));
    }

    public function create()
    {
        $adherents = Adherent::where('statut', 'actif')->get();
        $livres = Livre::with('categorie')->get();
        return view('reservations.create', compact('adherents', 'livres'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'adherent_id' => ['required', 'exists:adherents,id'],
            'livre_id' => ['required', 'exists:livres,id'],
        ]);

        $adherent = Adherent::findOrFail($request->input('adherent_id'));
        $livreId = (int) $request->input('livre_id');

        try {
            (new ReservationService())->reserver($adherent, $livreId);

            return redirect()->route('reservations.index')
                ->with('successMsg', 'Réservation enregistrée.');
        } catch (RegleMetierException $e) {
            return back()->withInput()->with('errorMsg', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $reservation = Reservation::findOrFail($id);
        $adherents = Adherent::all();
        $livres = Livre::all();
        return view('reservations.edit', compact('reservation', 'adherents', 'livres'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'adherent_id' => ['required', 'exists:adherents,id'],
            'livre_id' => ['required', 'exists:livres,id'],
        ]);

        $reservation = Reservation::findOrFail($id);
        $reservation->adherent_id = $request->input('adherent_id');
        $reservation->livre_id = $request->input('livre_id');
        $reservation->save();

        return redirect()->route('reservations.index')
            ->with('successMsg', 'Réservation modifiée.');
    }

    public function destroy($id)
    {
        $reservation = Reservation::findOrFail($id);
        $reservation->delete();

        return redirect()->route('reservations.index')
            ->with('successMsg', 'Réservation supprimée.');
    }

    /**
     * Confirme le retrait au guichet : crée le prêt de type "reservation"
     * (F-PRT-02). La présence de l'adhérent est obligatoire (RM4).
     */
    public function confirmerRetrait(Request $request, Reservation $reservation)
    {
        $request->validate([
            'adherent_present' => ['required', 'boolean'],
        ]);

        /** @var User $agent */
        $agent = auth()->guard('personnel')->user();

        try {
            (new ReservationService())->confirmerRetrait(
                $reservation,
                $agent,
                filter_var($request->input('adherent_present'), FILTER_VALIDATE_BOOLEAN)
            );

            return redirect()->route('reservations.index')
                ->with('successMsg', 'Retrait confirmé et prêt créé.');
        } catch (RegleMetierException $e) {
            return back()->with('errorMsg', $e->getMessage());
        }
    }
}
