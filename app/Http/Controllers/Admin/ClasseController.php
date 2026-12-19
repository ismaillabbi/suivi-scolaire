<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annee;
use App\Models\Classe;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClasseController extends Controller
{
    public function index(): View
    {
        return view('admin.classes.index', [
            'classes' => Classe::with('annee.cycle')->withCount('eleves')->orderBy('annee_id')->orderBy('nom')->get(),
            'annees' => Annee::with('cycle')->orderBy('cycle_id')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Classe::create($this->valider($request));

        return back()->with('succes', __('app.enregistre'));
    }

    public function edit(Classe $classe): View
    {
        return view('admin.classes.edit', ['classe' => $classe, 'annees' => Annee::with('cycle')->orderBy('cycle_id')->get()]);
    }

    public function update(Request $request, Classe $classe): RedirectResponse
    {
        $classe->update($this->valider($request));

        return redirect()->route('admin.classes.index')->with('succes', __('app.enregistre'));
    }

    public function destroy(Classe $classe): RedirectResponse
    {
        try {
            $classe->delete();
        } catch (QueryException) {
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return back()->with('succes', __('app.supprime'));
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:50'],
            'annee_id' => ['required', 'exists:annees,id'],
            'filiere' => ['nullable', 'string', 'max:50'],
            'annee_scolaire' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ]);
    }
}
