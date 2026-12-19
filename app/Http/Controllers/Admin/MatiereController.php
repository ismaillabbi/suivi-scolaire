<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Matiere;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatiereController extends Controller
{
    public function index(): View
    {
        return view('admin.matieres.index', ['matieres' => Matiere::orderBy('nom')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Matiere::create($request->validate(['nom' => ['required', 'string', 'max:100', 'unique:matieres,nom']]));

        return back()->with('succes', __('app.enregistre'));
    }

    public function edit(Matiere $matiere): View
    {
        return view('admin.matieres.edit', ['matiere' => $matiere]);
    }

    public function update(Request $request, Matiere $matiere): RedirectResponse
    {
        $matiere->update($request->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('matieres', 'nom')->ignore($matiere->id)],
        ]));

        return redirect()->route('admin.matieres.index')->with('succes', __('app.enregistre'));
    }

    public function destroy(Matiere $matiere): RedirectResponse
    {
        try {
            $matiere->delete();
        } catch (QueryException) {
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return back()->with('succes', __('app.supprime'));
    }
}
