<?php

namespace App\Http\Controllers;

use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\User;
use App\Services\EmpruntService;
use App\Exceptions\RegleMetierException;
use Illuminate\Http\Request;

/**
 * Gestion des prêts au guichet.
 * Utilise EmpruntService (transactions + verrouillage RM15) et restitue
 * les refus de règles métier à l'utilisateur via RegleMetierException.
 */
class EmpruntController extends Controller
{
    public function index()
    {
        $emprunts = Emprunt::with(['adherent', 'exemplaire.livre'])->latest()->get();
        return view('emprunts.index', compact('emprunts'));
    }

    public function create()
    {
        $adherents = Adherent::where('statut', 'actif')->get();
        $exemplaires = Exemplaire::where('statut', 'disponible')->with('livre')->get();
        return view('emprunts.create', compact('adherents', 'exemplaires'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'adherent_id' => ['required', 'exists:adherents,id'],
            'exemplaire_id' => ['required', 'exists:exemplaires,id'],
            'adherent_present' => ['required', 'boolean'],
        ]);

        $adherent = Adherent::findOrFail($request->input('adherent_id'));
        $exemplaire = Exemplaire::findOrFail($request->input('exemplaire_id'));
        /** @var User $agent */
        $agent = auth()->guard('personnel')->user();

        try {
            (new EmpruntService())->emprunterAuGuichet(
                $adherent,
                $exemplaire,
                $agent,
                filter_var($request->input('adherent_present'), FILTER_VALIDATE_BOOLEAN)
            );

            return redirect()->route('emprunts.index')
                ->with('successMsg', 'Prêt enregistré au guichet.');
        } catch (RegleMetierException $e) {
            return back()->withInput()->with('errorMsg', $e->getMessage());
        }
    }

    public function retourner(Request $request, $id)
    {
        $emprunt = Emprunt::findOrFail($id);
        /** @var User $agent */
        $agent = auth()->guard('personnel')->user();

        $request->validate([
            'adherent_present' => ['required', 'boolean'],
        ]);

        try {
            (new EmpruntService())->retourner(
                $emprunt,
                $agent,
                filter_var($request->input('adherent_present'), FILTER_VALIDATE_BOOLEAN)
            );

            return redirect()->route('emprunts.index')
                ->with('successMsg', 'Retour enregistré.');
        } catch (RegleMetierException $e) {
            return back()->with('errorMsg', $e->getMessage());
        }
    }
}
