<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Connexion de l'application mobile : on renvoie un jeton Sanctum (pas de session ni de cookie).
class AuthController extends Controller
{
    public function connexion(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'appareil' => ['nullable', 'string', 'max:100'],
        ]);
        $utilisateur = User::where('email', $donnees['email'])->first();

        if (! $utilisateur || ! Hash::check($donnees['password'], $utilisateur->password)) {
            throw ValidationException::withMessages(['email' => __('app.identifiants_incorrects')]);
        }
        // L'application est réservée aux parents ; l'administration et les enseignants utilisent le site.
        if ($utilisateur->role !== 'parent') {
            throw ValidationException::withMessages(['email' => __('app.parent_application')]);
        }

        $jeton = $utilisateur->createToken($donnees['appareil'] ?? 'mobile')->plainTextToken;

        return response()->json(['jeton' => $jeton, 'utilisateur' => MoiController::profil($utilisateur)]);
    }

    public function deconnexion(Request $request): JsonResponse
    {
        // On supprime le jeton utilisé et on oublie le téléphone pour les notifications.
        $request->user()->currentAccessToken()->delete();
        $request->user()->update(['token_fcm' => null]);

        return response()->json(['ok' => true]);
    }
}
