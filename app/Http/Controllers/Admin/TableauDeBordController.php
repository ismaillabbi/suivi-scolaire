<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Message;
use App\Models\Periode;
use App\Models\User;
use App\Services\CalculMoyennes;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Tableau de bord de l'administration (étape 9) : chiffres du jour, absences des 7 derniers jours,
// absences du mois et moyenne générale par classe.
class TableauDeBordController extends Controller
{
    public function __invoke(Request $request, CalculMoyennes $calcul): View
    {
        // Absences par jour sur les 7 derniers jours (pour le petit graphique en barres).
        $jours = collect(range(6, 0))->map(fn ($n) => today()->subDays($n));
        $parJour = $jours->map(fn ($j) => ['jour' => $j, 'n' => Absence::whereDate('date', $j)->count()]);

        // Période en cours (ou la plus récente commencée) pour les moyennes.
        $periode = Periode::whereDate('date_debut', '<=', today())->orderByDesc('date_debut')->first() ?? Periode::orderBy('date_debut')->first();

        $classes = Classe::with(['annee.cycle', 'annee.matieres', 'eleves.classe.annee.matieres'])->orderBy('nom')->get()->map(function ($c) use ($periode, $calcul) {
            $moyennes = $periode ? $c->eleves->map(fn ($e) => $calcul->pourEleve($e, $periode)['generale'])->filter(fn ($m) => $m !== null) : collect();

            return [
                'classe' => $c,
                'eleves' => $c->eleves->count(),
                'absences_mois' => Absence::whereIn('eleve_id', $c->eleves->pluck('id'))->whereYear('date', now()->year)->whereMonth('date', now()->month)->count(),
                // Moyenne de la classe = moyenne des moyennes générales des élèves qui ont des notes publiées.
                'moyenne' => $moyennes->isNotEmpty() ? round($moyennes->avg(), 2) : null,
                'note_max' => $c->annee->cycle->note_max,
            ];
        });

        return view('admin.tableau', [
            'chiffres' => [
                'absences_jour' => Absence::whereDate('date', today())->count(),
                'justifications' => Absence::where('statut', 'en_attente')->count(),
                'messages_non_lus' => Message::nonLusPour($request->user()),
                'eleves' => Eleve::count(),
                'enseignants' => User::where('role', 'enseignant')->count(),
                'parents' => User::where('role', 'parent')->count(),
            ],
            'parJour' => $parJour,
            'maxJour' => max(1, $parJour->max('n')),
            'classes' => $classes,
            'periode' => $periode,
        ]);
    }
}
