<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annee;
use App\Models\Cycle;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnneeController extends Controller
{
    public function index(): View
    {
        return view('admin.annees.index', [
            'annees' => Annee::with('cycle')->orderBy('cycle_id')->orderBy('id')->get(),
            'cycles' => Cycle::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Annee::create($this->valider($request));

        return back()->with('succes', __('app.enregistre'));
    }

    public function edit(Annee $annee): View
    {
        return view('admin.annees.edit', ['annee' => $annee, 'cycles' => Cycle::orderBy('id')->get()]);
    }

    public function update(Request $request, Annee $annee): RedirectResponse
    {
        $annee->update($this->valider($request));

        return redirect()->route('admin.annees.index')->with('succes', __('app.enregistre'));
    }

    public function destroy(Annee $annee): RedirectResponse
    {
        try {
            $annee->delete();
        } catch (QueryException) {
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return back()->with('succes', __('app.supprime'));
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:50'],
            'cycle_id' => ['required', 'exists:cycles,id'],
        ]);
    }
}
