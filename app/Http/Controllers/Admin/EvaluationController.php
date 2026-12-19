<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Evaluation;
use App\Services\Notificateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// L'administration relit les notes puis les publie : les parents ne voient que les notes publiées.
class EvaluationController extends Controller
{
    public function index(Request $request): View
    {
        $classes = Classe::orderBy('nom')->get();
        $etat = $request->query('etat', 'a_publier');

        return view('admin.evaluations.index', [
            'classes' => $classes,
            'classeId' => (int) $request->query('classe'),
            'etat' => $etat,
            'evaluations' => Evaluation::with(['classe', 'matiere', 'periode'])->withCount('notes')
                ->when($request->query('classe'), fn ($q, $c) => $q->where('classe_id', $c))
                ->when($etat === 'a_publier', fn ($q) => $q->where('publiee', false))
                ->when($etat === 'publiees', fn ($q) => $q->where('publiee', true))
                ->orderByDesc('date')->get(),
        ]);
    }

    public function show(Evaluation $evaluation): View
    {
        $evaluation->load(['classe.annee.cycle', 'matiere', 'periode']);
        $notes = $evaluation->notes()->with('eleve')->get()->sortBy(fn ($n) => $n->eleve->nom.$n->eleve->prenom);

        return view('admin.evaluations.show', [
            'evaluation' => $evaluation,
            'notes' => $notes,
            'stats' => $notes->isEmpty() ? null : [
                'moyenne' => round($notes->avg('valeur'), 2),
                'min' => $notes->min('valeur'),
                'max' => $notes->max('valeur'),
            ],
            'sansNote' => $evaluation->classe->eleves()->count() - $notes->count(),
        ]);
    }

    public function publier(Evaluation $evaluation, Notificateur $notificateur): RedirectResponse
    {
        if (! $evaluation->publiee) {
            $evaluation->update(['publiee' => true]);
            // Une notification pour chaque parent d'un élève noté.
            foreach ($evaluation->notes()->with('eleve.parents')->get() as $note) {
                $notificateur->parentsDe($note->eleve, 'note', 'app.notif.note', [
                    'matiere' => $evaluation->matiere->nom,
                    'valeur' => rtrim(rtrim(number_format($note->valeur, 2, '.', ''), '0'), '.'),
                    'max' => $evaluation->noteMax(),
                ]);
            }
        }

        return back()->with('succes', __('app.publiee_ok'));
    }

    public function depublier(Evaluation $evaluation): RedirectResponse
    {
        $evaluation->update(['publiee' => false]);

        return back()->with('succes', __('app.depubliee_ok'));
    }
}
