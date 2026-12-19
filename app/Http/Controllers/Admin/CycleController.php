<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cycle;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CycleController extends Controller
{
    public function index(): View
    {
        return view('admin.cycles.index', ['cycles' => Cycle::withCount('annees')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Cycle::create($this->valider($request));

        return back()->with('succes', __('app.enregistre'));
    }

    public function edit(Cycle $cycle): View
    {
        return view('admin.cycles.edit', ['cycle' => $cycle]);
    }

    public function update(Request $request, Cycle $cycle): RedirectResponse
    {
        $cycle->update($this->valider($request));

        return redirect()->route('admin.cycles.index')->with('succes', __('app.enregistre'));
    }

    public function destroy(Cycle $cycle): RedirectResponse
    {
        try {
            $cycle->delete();
        } catch (QueryException) {
            // Clé étrangère : le cycle a encore des années.
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return back()->with('succes', __('app.supprime'));
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:50'],
            'note_max' => ['required', 'in:10,20'],
        ]);
    }
}
