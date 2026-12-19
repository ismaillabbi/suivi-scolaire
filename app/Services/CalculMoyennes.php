<?php

namespace App\Services;

use App\Models\Annee;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Periode;
use Illuminate\Support\Collection;

// Les moyennes ne sont pas stockées en base : elles sont recalculées à partir des notes
// (pas de redondance, et une note corrigée corrige automatiquement la moyenne).
class CalculMoyennes
{
    /**
     * Moyennes d'un élève pour une période, à partir des évaluations publiées.
     *
     * Moyenne d'une matière = somme(note × poids) / somme(poids), avec examen = 2 et devoir = 1.
     * Moyenne générale = somme(moyenne matière × coefficient) / somme(coefficients des matières notées).
     *
     * @return array{matieres: Collection, generale: ?float}
     */
    public function pourEleve(Eleve $eleve, Periode $periode, bool $publieesSeulement = true): array
    {
        $annee = $eleve->classe->annee;
        $coefficients = $this->coefficients($annee);

        $notes = $eleve->notes()
            ->whereHas('evaluation', function ($q) use ($periode, $eleve, $publieesSeulement) {
                $q->where('periode_id', $periode->id)->where('classe_id', $eleve->classe_id);
                if ($publieesSeulement) {
                    $q->where('publiee', true);
                }
            })
            ->with('evaluation.matiere')->get();

        $matieres = $notes->groupBy(fn ($n) => $n->evaluation->matiere_id)->map(function ($notesMatiere) use ($coefficients) {
            $somme = 0;
            $poids = 0;
            foreach ($notesMatiere as $note) {
                $p = Evaluation::POIDS[$note->evaluation->type] ?? 1;
                $somme += $note->valeur * $p;
                $poids += $p;
            }
            $matiere = $notesMatiere->first()->evaluation->matiere;

            return [
                'matiere' => $matiere,
                'coefficient' => $coefficients[$matiere->id] ?? 1,
                'moyenne' => round($somme / $poids, 2),
            ];
        })->values();

        $sommeCoef = $matieres->sum('coefficient');
        $generale = $sommeCoef > 0
            ? round($matieres->sum(fn ($m) => $m['moyenne'] * $m['coefficient']) / $sommeCoef, 2)
            : null;

        return ['matieres' => $matieres, 'generale' => $generale];
    }

    /** @return array<int, float> matiere_id => coefficient */
    private function coefficients(Annee $annee): array
    {
        return $annee->matieres->mapWithKeys(fn ($m) => [$m->id => (float) $m->pivot->coefficient])->all();
    }
}
