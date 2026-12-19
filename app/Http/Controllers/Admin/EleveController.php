<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EleveController extends Controller
{
    public function index(Request $request): View
    {
        $classes = Classe::with('annee.cycle')->orderBy('annee_id')->orderBy('nom')->get();
        $classe = $classes->firstWhere('id', (int) $request->query('classe'));

        return view('admin.eleves.index', [
            'classes' => $classes,
            'classe' => $classe,
            'eleves' => Eleve::with(['classe', 'parents'])
                ->when($classe, fn ($q) => $q->where('classe_id', $classe->id))
                ->orderBy('nom')->orderBy('prenom')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $eleve = Eleve::create($this->valider($request));

        // Après l'ajout, on ouvre la fiche pour lier les parents.
        return redirect()->route('admin.eleves.edit', $eleve)->with('succes', __('app.enregistre'));
    }

    public function edit(Eleve $eleve): View
    {
        return view('admin.eleves.edit', [
            'eleve' => $eleve->load('parents'),
            'classes' => Classe::with('annee.cycle')->orderBy('annee_id')->orderBy('nom')->get(),
            // Parents qui ne sont pas encore liés à cet élève.
            'parents' => User::where('role', 'parent')->whereNotIn('id', $eleve->parents->pluck('id'))->orderBy('nom')->get(),
        ]);
    }

    public function update(Request $request, Eleve $eleve): RedirectResponse
    {
        $eleve->update($this->valider($request));

        return back()->with('succes', __('app.enregistre'));
    }

    public function destroy(Eleve $eleve): RedirectResponse
    {
        try {
            $eleve->delete(); // ses liens parents, notes et absences partent avec lui (cascade)
        } catch (QueryException) {
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return redirect()->route('admin.eleves.index')->with('succes', __('app.supprime'));
    }

    // Lier un parent à l'élève (table parent_eleve).
    public function lierParent(Request $request, Eleve $eleve): RedirectResponse
    {
        $donnees = $request->validate([
            'parent_id' => ['required', Rule::exists('utilisateurs', 'id')->where('role', 'parent')],
            'lien' => ['required', 'in:pere,mere,tuteur'],
        ]);
        $eleve->parents()->syncWithoutDetaching([$donnees['parent_id'] => ['lien' => $donnees['lien']]]);

        return back()->with('succes', __('app.enregistre'));
    }

    public function delierParent(Eleve $eleve, User $parent): RedirectResponse
    {
        $eleve->parents()->detach($parent->id);

        return back()->with('succes', __('app.supprime'));
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:50'],
            'prenom' => ['required', 'string', 'max:50'],
            'date_naissance' => ['required', 'date', 'before:today'],
            'classe_id' => ['required', 'exists:classes,id'],
        ]);
    }
}
