<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Evaluation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Tableau de bord de l'enseignant (étape 9) : ses classes et ce qui l'attend.
class AccueilController extends Controller
{
    public function __invoke(Request $request): View
    {
        $moi = $request->user();
        $affectations = $moi->enseignements()->with(['classe.annee.cycle', 'matiere'])->get();
        $classes = $affectations->pluck('classe_id')->unique();

        return view('enseignant.accueil', [
            'affectations' => $affectations,
            'chiffres' => [
                'messages_non_lus' => Message::nonLusPour($moi),
                // Évaluations de ses couples (classe, matière) pas encore publiées par l'administration.
                'evaluations_non_publiees' => $affectations->isEmpty() ? 0 : Evaluation::where('publiee', false)
                    ->where(fn ($q) => $affectations->each(fn ($a) => $q->orWhere(fn ($w) => $w->where('classe_id', $a->classe_id)->where('matiere_id', $a->matiere_id))))
                    ->count(),
                'absences_semaine' => Absence::whereIn('eleve_id', fn ($q) => $q->select('id')->from('eleves')->whereIn('classe_id', $classes))
                    ->whereDate('date', '>=', today()->subDays(6))->count(),
            ],
        ]);
    }
}
