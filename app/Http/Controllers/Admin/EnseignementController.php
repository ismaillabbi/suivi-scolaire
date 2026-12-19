<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Enseignement;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Affectations : quel enseignant enseigne quelle matière dans quelle classe.
class EnseignementController extends Controller
{
    public function index(): View
    {
        return view('admin.enseignements.index', [
            'affectations' => Enseignement::with(['enseignant', 'classe.annee', 'matiere'])->get()
                ->sortBy(fn ($e) => $e->classe->nom.$e->matiere->nom),
            'enseignants' => User::where('role', 'enseignant')->orderBy('nom')->get(),
            'classes' => Classe::with('annee.cycle')->orderBy('annee_id')->orderBy('nom')->get(),
            'matieres' => Matiere::orderBy('nom')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'enseignant_id' => ['required', Rule::exists('utilisateurs', 'id')->where('role', 'enseignant')],
            'classe_id' => ['required', 'exists:classes,id'],
            'matiere_id' => ['required', 'exists:matieres,id'],
        ]);

        // Règle métier : la matière doit faire partie du programme de l'année de cette classe.
        $classe = Classe::findOrFail($donnees['classe_id']);
        if (! $classe->annee->matieres()->whereKey($donnees['matiere_id'])->exists()) {
            return back()->withErrors(['matiere_id' => __('app.matiere_hors_programme')])->withInput();
        }

        // Une même matière dans une même classe n'a qu'un enseignant.
        Enseignement::where(['classe_id' => $donnees['classe_id'], 'matiere_id' => $donnees['matiere_id']])->delete();
        Enseignement::create($donnees);

        return back()->with('succes', __('app.enregistre'));
    }

    public function destroy(User $enseignant, Classe $classe, Matiere $matiere): RedirectResponse
    {
        Enseignement::cle($enseignant->id, $classe->id, $matiere->id)->delete();

        return back()->with('succes', __('app.supprime'));
    }
}
