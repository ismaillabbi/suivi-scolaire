<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annee;
use App\Models\Matiere;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Matières d'une année et leurs coefficients (table "programme").
class ProgrammeController extends Controller
{
    public function index(Request $request): View
    {
        $annees = Annee::with('cycle')->orderBy('cycle_id')->orderBy('id')->get();
        $annee = $annees->firstWhere('id', (int) $request->query('annee')) ?? $annees->first();

        return view('admin.programme.index', [
            'annees' => $annees,
            'annee' => $annee,
            'programme' => $annee?->matieres()->orderBy('nom')->get() ?? collect(),
            'matieres' => Matiere::orderBy('nom')->get(),
        ]);
    }

    // Ajoute la matière à l'année, ou change son coefficient si elle y est déjà.
    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'annee_id' => ['required', 'exists:annees,id'],
            'matiere_id' => ['required', 'exists:matieres,id'],
            'coefficient' => ['required', 'numeric', 'between:0.5,10'],
        ]);

        Annee::findOrFail($donnees['annee_id'])->matieres()
            ->syncWithoutDetaching([$donnees['matiere_id'] => ['coefficient' => $donnees['coefficient']]]);

        return redirect()->route('admin.programme.index', ['annee' => $donnees['annee_id']])->with('succes', __('app.enregistre'));
    }

    public function destroy(Annee $annee, Matiere $matiere): RedirectResponse
    {
        $annee->matieres()->detach($matiere->id);

        return redirect()->route('admin.programme.index', ['annee' => $annee->id])->with('succes', __('app.supprime'));
    }
}
