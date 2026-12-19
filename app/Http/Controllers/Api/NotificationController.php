<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->notifs()->orderByDesc('date')->limit(50)->get()->map(fn ($n) => [
            'id' => $n->id, 'type' => $n->type, 'contenu' => $n->contenu, 'date' => $n->date->toIso8601String(), 'lu' => $n->lu,
        ]));
    }

    public function marquerLues(Request $request): JsonResponse
    {
        $request->user()->notifs()->where('lu', false)->update(['lu' => true]);

        return response()->json(['ok' => true]);
    }

    // Annonces à sens unique, en lecture seule (maquette m6).
    public function annonces(Request $request): JsonResponse
    {
        return response()->json(Annonce::visiblesPour($request->user())->with(['cycle', 'classe'])->orderByDesc('date_publication')->limit(50)->get()
            ->map(fn ($a) => ['id' => $a->id, 'titre' => $a->titre, 'contenu' => $a->contenu, 'date' => $a->date_publication->toIso8601String(), 'cible' => $a->cible()]));
    }
}
