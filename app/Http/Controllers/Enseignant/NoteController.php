<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Note;
use App\Models\Periode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    use Affectation;

    // Choix de la classe/matière et de la période, liste des évaluations.
    public function index(Request $request): View
    {
        $affectations = $request->user()->enseignements()->with(['classe.annee.cycle', 'matiere'])->get();
        $choix = $affectations->first(fn ($a) => $a->classe_id == $request->query('classe') && $a->matiere_id == $request->query('matiere'))
            ?? $affectations->first();
        $periodes = Periode::orderBy('date_debut')->get();
        $periode = $periodes->firstWhere('id', (int) $request->query('periode'))
            ?? $periodes->first(fn ($p) => now()->between($p->date_debut, $p->date_fin)) ?? $periodes->last();

        $evaluations = ($choix && $periode)
            ? Evaluation::where(['classe_id' => $choix->classe_id, 'matiere_id' => $choix->matiere_id, 'periode_id' => $periode->id])
                ->withCount('notes')->orderBy('date')->get()
            : collect();

        return view('enseignant.notes.index', compact('affectations', 'choix', 'periodes', 'periode', 'evaluations'));
    }

    public function storeEvaluation(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'classe_id' => ['required', 'exists:classes,id'],
            'matiere_id' => ['required', 'exists:matieres,id'],
            'periode_id' => ['required', 'exists:periodes,id'],
            'type' => ['required', 'in:devoir,examen'],
            'date' => ['required', 'date'],
        ]);
        $this->verifierAffectation($request->user(), $donnees['classe_id'], $donnees['matiere_id']);

        $evaluation = Evaluation::create($donnees);

        return redirect()->route('enseignant.notes.saisie', $evaluation);
    }

    // Tableau de saisie : un champ par élève de la classe.
    public function saisie(Request $request, Evaluation $evaluation): View
    {
        $this->verifierAffectation($request->user(), $evaluation->classe_id, $evaluation->matiere_id);

        return view('enseignant.notes.saisie', [
            'evaluation' => $evaluation->load(['classe.annee.cycle', 'matiere', 'periode']),
            'eleves' => $evaluation->classe->eleves()->orderBy('nom')->orderBy('prenom')->get(),
            'notes' => $evaluation->notes()->pluck('valeur', 'eleve_id'),
        ]);
    }

    public function enregistrer(Request $request, Evaluation $evaluation): RedirectResponse
    {
        $this->verifierAffectation($request->user(), $evaluation->classe_id, $evaluation->matiere_id);
        // Une évaluation publiée est figée : l'administration doit d'abord annuler la publication.
        if ($evaluation->publiee) {
            return back()->with('erreur', __('app.evaluation_publiee_figee'));
        }

        $max = $evaluation->noteMax();
        $request->validate(['notes' => ['array'], 'notes.*' => ['nullable', 'numeric', 'between:0,'.$max]]);
        $eleves = $evaluation->classe->eleves()->pluck('id');

        foreach ($eleves as $eleveId) {
            $valeur = $request->input("notes.$eleveId");
            $cle = ['eleve_id' => $eleveId, 'evaluation_id' => $evaluation->id];
            if ($valeur === null || $valeur === '') {
                Note::where($cle)->delete(); // case vide = pas de note
            } else {
                Note::updateOrInsert($cle, ['valeur' => $valeur, 'updated_at' => now(), 'created_at' => now()]);
            }
        }

        return back()->with('succes', __('app.enregistre'));
    }
}
