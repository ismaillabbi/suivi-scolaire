<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Le parent justifie une absence depuis l'application (maquette m4).
class JustificationController extends Controller
{
    public function store(Request $request, Absence $absence): JsonResponse
    {
        abort_unless($request->user()->estParentDe($absence->eleve), 403);
        if ($absence->statut !== 'non_justifiee') {
            return response()->json(['message' => __('app.deja_traitee')], 422);
        }

        $donnees = $request->validate([
            'motif' => ['required', 'string', 'max:500'],
            // Photo ou PDF, 4 Mo au plus.
            'justificatif' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        // Le fichier va dans le dossier privé (storage/app/private/justificatifs), jamais dans le dossier public.
        $chemin = $request->file('justificatif')?->store('justificatifs', 'local');
        $absence->update(['statut' => 'en_attente', 'motif' => $donnees['motif'], 'justificatif' => $chemin]);

        return response()->json(['ok' => true, 'statut' => 'en_attente', 'statut_libelle' => __('app.statut.en_attente')]);
    }
}
