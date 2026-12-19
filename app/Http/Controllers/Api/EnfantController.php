<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Evaluation;
use App\Models\Periode;
use App\Models\User;
use App\Services\CalculMoyennes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Tout ce que le parent voit sur ses enfants. Règle de sécurité : jamais l'enfant d'un autre.
class EnfantController extends Controller
{
    private function verifier(Request $request, Eleve $eleve): void
    {
        abort_unless($request->user()->estParentDe($eleve), 403);
    }

    public function index(Request $request): JsonResponse
    {
        $enfants = $request->user()->enfants()->with('classe.annee.cycle')->orderBy('prenom')->get();

        return response()->json($enfants->map(fn ($e) => [
            'id' => $e->id,
            'nom' => $e->nom,
            'prenom' => $e->prenom,
            'classe' => $e->classe->nom,
            'cycle' => $e->classe->annee->cycle->libelle(),
            'note_max' => $e->classe->annee->cycle->note_max,
            'lien' => $e->pivot->lien,
        ]));
    }

    // Résumé de la page d'accueil (maquette m1).
    public function resume(Request $request, Eleve $eleve, CalculMoyennes $calcul): JsonResponse
    {
        $this->verifier($request, $eleve);
        $periode = $this->periodeCourante();

        return response()->json([
            'periode' => $periode?->nom,
            'moyenne_generale' => $periode ? $calcul->pourEleve($eleve, $periode)['generale'] : null,
            'absences_mois' => $eleve->absences()->whereYear('date', now()->year)->whereMonth('date', now()->month)->count(),
            'absences_a_justifier' => $eleve->absences()->where('statut', 'non_justifiee')->count(),
            'messages_non_lus' => $request->user()->conversationsParent()->where('eleve_id', $eleve->id)->get()
                ->sum(fn ($c) => $c->nonLusPour($request->user())),
        ]);
    }

    // Notes publiées d'une période, avec les moyennes (maquette m2).
    public function notes(Request $request, Eleve $eleve, CalculMoyennes $calcul): JsonResponse
    {
        $this->verifier($request, $eleve);
        $periodes = Periode::orderBy('date_debut')->get();
        $periode = $periodes->firstWhere('id', (int) $request->query('periode')) ?? $this->periodeCourante();
        if (! $periode) {
            return response()->json(['periodes' => [], 'periode_id' => null, 'matieres' => [], 'moyenne_generale' => null]);
        }
        $resultat = $calcul->pourEleve($eleve, $periode);

        // Détail des notes publiées par matière.
        $notes = $eleve->notes()->with('evaluation')->whereHas('evaluation', fn ($q) => $q->where('publiee', true)
            ->where('periode_id', $periode->id)->where('classe_id', $eleve->classe_id))->get()
            ->groupBy(fn ($n) => $n->evaluation->matiere_id);

        return response()->json([
            'periodes' => $periodes->map(fn ($p) => ['id' => $p->id, 'nom' => $p->nom]),
            'periode_id' => $periode->id,
            'moyenne_generale' => $resultat['generale'],
            'matieres' => $resultat['matieres']->map(fn ($m) => [
                'matiere' => $m['matiere']->nom,
                'coefficient' => $m['coefficient'],
                'moyenne' => $m['moyenne'],
                'notes' => ($notes[$m['matiere']->id] ?? collect())->sortBy(fn ($n) => $n->evaluation->date)->values()->map(fn ($n) => [
                    'type' => $n->evaluation->type,
                    'type_libelle' => __('app.type.'.$n->evaluation->type),
                    'date' => $n->evaluation->date->format('Y-m-d'),
                    'valeur' => $n->valeur,
                    'poids' => Evaluation::POIDS[$n->evaluation->type] ?? 1,
                ]),
            ])->values(),
        ]);
    }

    // Absences de l'enfant avec leur statut (maquette m3).
    public function absences(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifier($request, $eleve);

        return response()->json($eleve->absences()->with('matiere')->orderByDesc('date')->orderByDesc('heure_debut')->get()->map(fn ($a) => [
            'id' => $a->id,
            'date' => $a->date->format('Y-m-d'),
            'seance' => $a->seance(),
            'matiere' => $a->matiere->nom,
            'statut' => $a->statut,
            'statut_libelle' => __('app.statut.'.$a->statut),
            'motif' => $a->motif,
            'peut_justifier' => $a->statut === 'non_justifiee',
        ]));
    }

    // Membres de l'école que le parent peut contacter à propos de cet enfant :
    // l'administration et les enseignants de sa classe.
    public function interlocuteurs(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifier($request, $eleve);
        $admins = User::where('role', 'admin')->orderBy('id')->get()
            ->map(fn ($u) => ['id' => $u->id, 'nom' => $u->nomComplet(), 'role' => __('app.role.admin')]);
        $profs = Enseignement::with(['enseignant', 'matiere'])->where('classe_id', $eleve->classe_id)->get()
            ->map(fn ($e) => ['id' => $e->enseignant_id, 'nom' => $e->enseignant->nomComplet(), 'role' => $e->matiere->nom]);

        return response()->json($admins->concat($profs)->values());
    }

    private function periodeCourante(): ?Periode
    {
        return Periode::whereDate('date_debut', '<=', today())->whereDate('date_fin', '>=', today())->first()
            ?? Periode::whereDate('date_debut', '<=', today())->orderByDesc('date_debut')->first()
            ?? Periode::orderBy('date_debut')->first();
    }
}
