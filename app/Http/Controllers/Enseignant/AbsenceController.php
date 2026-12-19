<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Classe;
use App\Models\Matiere;
use App\Services\Notificateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// L'appel d'une séance : l'enseignant coche les absents puis valide.
class AbsenceController extends Controller
{
    use Affectation;

    public function index(Request $request): View
    {
        $affectations = $request->user()->enseignements()->with(['classe', 'matiere'])->get();
        $choix = $affectations->first(fn ($a) => $a->classe_id == $request->query('classe') && $a->matiere_id == $request->query('matiere'))
            ?? $affectations->first();
        $date = $request->query('date', now()->format('Y-m-d'));
        $debut = $request->query('heure_debut', '08:00');
        $fin = $request->query('heure_fin', '09:00');

        $eleves = collect();
        $absents = collect();
        if ($choix) {
            $eleves = $choix->classe->eleves()->orderBy('nom')->orderBy('prenom')->get();
            // Absences déjà enregistrées pour cette séance (pour corriger un appel).
            $absents = Absence::whereIn('eleve_id', $eleves->pluck('id'))
                ->whereDate('date', $date)->where(['heure_debut' => $debut.':00', 'matiere_id' => $choix->matiere_id])
                ->pluck('statut', 'eleve_id');
        }

        return view('enseignant.absences.index', compact('affectations', 'choix', 'date', 'debut', 'fin', 'eleves', 'absents'));
    }

    public function store(Request $request, Notificateur $notificateur): RedirectResponse
    {
        $donnees = $request->validate([
            'classe_id' => ['required', 'exists:classes,id'],
            'matiere_id' => ['required', 'exists:matieres,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'absents' => ['array'],
            'absents.*' => ['integer'],
        ]);
        $this->verifierAffectation($request->user(), $donnees['classe_id'], $donnees['matiere_id']);

        $classe = Classe::findOrFail($donnees['classe_id']);
        $matiere = Matiere::findOrFail($donnees['matiere_id']);
        $coches = collect($donnees['absents'] ?? [])->map(fn ($id) => (int) $id);
        $nouveaux = 0;

        foreach ($classe->eleves as $eleve) {
            $seance = ['eleve_id' => $eleve->id, 'heure_debut' => $donnees['heure_debut'].':00', 'matiere_id' => $matiere->id];
            // whereDate : comparaison sur le jour seulement, quel que soit le format de stockage.
            $existante = Absence::where($seance)->whereDate('date', $donnees['date'])->first();

            if ($coches->contains($eleve->id) && ! $existante) {
                Absence::create($seance + ['date' => $donnees['date'], 'heure_fin' => $donnees['heure_fin'], 'enseignant_id' => $request->user()->id]);
                // Le cœur du projet : le parent est prévenu dès la validation de l'appel.
                $notificateur->parentsDe($eleve, 'absence', 'app.notif.absence', [
                    'matiere' => $matiere->nom,
                    'date' => date('d-m-Y', strtotime($donnees['date'])),
                    'seance' => $donnees['heure_debut'].' - '.$donnees['heure_fin'],
                ]);
                $nouveaux++;
            } elseif (! $coches->contains($eleve->id) && $existante && $existante->statut === 'non_justifiee') {
                // Correction d'une erreur d'appel : on retire l'absence tant qu'elle n'est pas en cours de justification.
                $existante->delete();
            }
        }

        return redirect()->route('enseignant.absences.index', [
            'classe' => $classe->id, 'matiere' => $matiere->id, 'date' => $donnees['date'],
            'heure_debut' => $donnees['heure_debut'], 'heure_fin' => $donnees['heure_fin'],
        ])->with('succes', __('app.appel_enregistre', ['n' => $nouveaux]));
    }
}
