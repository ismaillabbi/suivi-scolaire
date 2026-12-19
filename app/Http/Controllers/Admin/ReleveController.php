<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Periode;
use App\Services\CalculMoyennes;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Relevé d'une classe pour une période : moyenne de chaque matière et moyenne générale.
class ReleveController extends Controller
{
    public function __invoke(Request $request, CalculMoyennes $calcul): View
    {
        $classes = Classe::with('annee.cycle')->orderBy('nom')->get();
        $periodes = Periode::orderBy('date_debut')->get();
        $classe = $classes->firstWhere('id', (int) $request->query('classe')) ?? $classes->first();
        $periode = $periodes->firstWhere('id', (int) $request->query('periode')) ?? $periodes->first();

        $lignes = collect();
        $matieres = collect();
        if ($classe && $periode) {
            $matieres = $classe->annee->matieres()->orderBy('nom')->get();
            $lignes = $classe->eleves()->orderBy('nom')->orderBy('prenom')->get()->map(fn ($eleve) => [
                'eleve' => $eleve,
                'resultat' => $calcul->pourEleve($eleve, $periode),
            ]);
        }

        return view('admin.releve', compact('classes', 'periodes', 'classe', 'periode', 'matieres', 'lignes'));
    }
}
