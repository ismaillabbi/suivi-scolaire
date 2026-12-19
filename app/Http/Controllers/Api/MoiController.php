<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(self::profil($request->user()));
    }

    // Le parent change sa langue, ou l'application enregistre le jeton FCM du téléphone.
    public function update(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'langue' => ['sometimes', 'in:ar,fr,en'],
            'token_fcm' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $request->user()->update($donnees);

        return response()->json(self::profil($request->user()->fresh()));
    }

    public static function profil(User $u): array
    {
        return ['id' => $u->id, 'nom' => $u->nom, 'prenom' => $u->prenom, 'email' => $u->email, 'telephone' => $u->telephone, 'langue' => $u->langue];
    }
}
