<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Classe;
use App\Services\Notificateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Suivi des absences et traitement des justifications envoyées par les parents.
class AbsenceController extends Controller
{
    public function index(Request $request): View
    {
        $statut = in_array($request->query('statut'), Absence::STATUTS, true) ? $request->query('statut') : 'en_attente';

        return view('admin.absences.index', [
            'statut' => $statut,
            'classes' => Classe::orderBy('nom')->get(),
            'classeId' => (int) $request->query('classe'),
            'absences' => Absence::with(['eleve.classe', 'matiere', 'enseignant'])
                ->where('statut', $statut)
                ->when($request->query('classe'), fn ($q, $c) => $q->whereHas('eleve', fn ($e) => $e->where('classe_id', $c)))
                ->orderByDesc('date')->orderByDesc('heure_debut')->limit(200)->get(),
            'compteurs' => Absence::selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut'),
        ]);
    }

    public function valider(Absence $absence, Notificateur $notificateur): RedirectResponse
    {
        return $this->traiter($absence, 'justifiee', 'app.notif.justification_acceptee', $notificateur);
    }

    public function refuser(Absence $absence, Notificateur $notificateur): RedirectResponse
    {
        return $this->traiter($absence, 'refusee', 'app.notif.justification_refusee', $notificateur);
    }

    // Le justificatif (photo) est gardé dans un dossier privé : seul l'administrateur connecté peut l'ouvrir.
    public function justificatif(Absence $absence): StreamedResponse
    {
        abort_unless($absence->justificatif && Storage::disk('local')->exists($absence->justificatif), 404);

        return Storage::disk('local')->response($absence->justificatif);
    }

    private function traiter(Absence $absence, string $statut, string $cle, Notificateur $notificateur): RedirectResponse
    {
        // On ne traite qu'une justification envoyée et pas encore traitée.
        if ($absence->statut !== 'en_attente') {
            return back()->with('erreur', __('app.deja_traitee'));
        }
        $absence->update(['statut' => $statut]);
        $notificateur->parentsDe($absence->eleve, 'absence', $cle, [
            'date' => $absence->date->format('d-m-Y'),
            'matiere' => $absence->matiere->nom,
        ]);

        return back()->with('succes', __('app.enregistre'));
    }
}
