<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    public function index(): View
    {
        return view('admin.periodes.index', ['periodes' => Periode::orderBy('date_debut')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Periode::create($this->valider($request));

        return back()->with('succes', __('app.enregistre'));
    }

    public function edit(Periode $periode): View
    {
        return view('admin.periodes.edit', ['periode' => $periode]);
    }

    public function update(Request $request, Periode $periode): RedirectResponse
    {
        $periode->update($this->valider($request));

        return redirect()->route('admin.periodes.index')->with('succes', __('app.enregistre'));
    }

    public function destroy(Periode $periode): RedirectResponse
    {
        try {
            $periode->delete();
        } catch (QueryException) {
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return back()->with('succes', __('app.supprime'));
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:50'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after:date_debut'],
            'annee_scolaire' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ]);
    }
}
