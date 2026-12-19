<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\View\View;

class TableauDeBordController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.tableau', [
            'chiffres' => [
                'absences_jour' => Absence::whereDate('date', today())->count(),
                'justifications' => Absence::where('statut', 'en_attente')->count(),
                'eleves' => Eleve::count(),
                'classes' => Classe::count(),
                'enseignants' => User::where('role', 'enseignant')->count(),
                'parents' => User::where('role', 'parent')->count(),
                'cycles' => Cycle::count(),
                'matieres' => Matiere::count(),
            ],
        ]);
    }
}
