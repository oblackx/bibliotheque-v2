<?php

namespace App\Http\Controllers;

use App\Models\Adherent;
use App\Models\Sanction;
use App\Models\User;
use App\Services\SanctionService;
use App\Exceptions\RegleMetierException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gestion des sanctions (F-SAN-01 à F-SAN-06).
 * Utilise SanctionService ; la levée exige un motif obligatoire (SEC-14).
 */
class SanctionController extends Controller
{
    public function index()
    {
        $sanctions = Sanction::with('adherent')->latest()->get();
        return view('sanctions.index', compact('sanctions'));
    }

    public function create()
    {
        $adherents = Adherent::where('statut', 'actif')->get();
        return view('sanctions.create', compact('adherents'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'adherent_id' => ['required', 'exists:adherents,id'],
            'type' => ['required', Rule::in(['avertissement', 'exclusion'])],
            'motif' => ['required', 'max:255'],
            'date_fin' => ['nullable', 'date'],
        ]);

        $adherent = Adherent::findOrFail($request->input('adherent_id'));
        /** @var User $agent */
        $agent = auth()->guard('personnel')->user();

        try {
            $sanctionService = new SanctionService();

            if ($request->input('type') === 'exclusion') {
                $sanctionService->appliquerExclusion(
                    $adherent,
                    $request->input('motif'),
                    null,
                    $agent
                );
            } else {
                // Avertissement sans emprunt lié : création directe simple
                Sanction::create([
                    'adherent_id' => $adherent->id,
                    'type' => 'avertissement',
                    'date_debut' => today(),
                    'date_fin' => null,
                    'motif' => $request->input('motif'),
                    'levee' => false,
                ]);
            }

            return redirect()->route('sanctions.index')
                ->with('successMsg', 'Sanction enregistrée.');
        } catch (RegleMetierException $e) {
            return back()->withInput()->with('errorMsg', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $sanction = Sanction::findOrFail($id);
        $adherents = Adherent::all();
        return view('sanctions.edit', compact('sanction', 'adherents'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'adherent_id' => ['required', 'exists:adherents,id'],
            'motif' => ['required', 'max:255'],
            'date_fin' => ['nullable', 'date'],
        ]);

        $sanction = Sanction::findOrFail($id);
        $sanction->adherent_id = $request->input('adherent_id');
        $sanction->motif = $request->input('motif');
        $sanction->date_fin = $request->input('date_fin');
        $sanction->save();

        return redirect()->route('sanctions.index')
            ->with('successMsg', 'Sanction modifiée.');
    }

    public function destroy($id)
    {
        $sanction = Sanction::findOrFail($id);
        $sanction->delete();

        return redirect()->route('sanctions.index')
            ->with('successMsg', 'Sanction supprimée.');
    }

    /**
     * Leve une sanction (F-SAN-05). Le motif est obligatoire.
     */
    public function lever(Request $request, Sanction $sanction)
    {
        $request->validate([
            'motif' => ['required', 'max:255'],
        ]);

        /** @var User $agent */
        $agent = auth()->guard('personnel')->user();

        try {
            (new SanctionService())->lever($sanction, $agent, $request->input('motif'));

            return back()->with('successMsg', 'Sanction levée.');
        } catch (RegleMetierException $e) {
            return back()->with('errorMsg', $e->getMessage());
        }
    }
}
