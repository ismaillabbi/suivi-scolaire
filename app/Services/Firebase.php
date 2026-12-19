<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Envoi d'une notification push avec l'API HTTP v1 de Firebase Cloud Messaging.
// 1) On signe un JWT avec la clé privée du compte de service (RS256).
// 2) Google l'échange contre un jeton d'accès OAuth2 (valable une heure, gardé en cache).
// 3) On envoie le message au téléphone identifié par son jeton FCM.
// Sans fichier de compte de service, l'envoi est simplement ignoré : le reste de l'application fonctionne.
class Firebase
{
    public function configure(): bool
    {
        $chemin = config('services.firebase.credentials');

        return $chemin && is_readable($chemin);
    }

    public function envoyer(string $jetonAppareil, string $titre, string $corps, array $donnees = []): bool
    {
        if (! $this->configure()) {
            return false;
        }
        $compte = json_decode(file_get_contents(config('services.firebase.credentials')), true);

        try {
            $reponse = Http::timeout(5)->withToken($this->jetonAcces($compte))
                ->post("https://fcm.googleapis.com/v1/projects/{$compte['project_id']}/messages:send", [
                    'message' => [
                        'token' => $jetonAppareil,
                        'notification' => ['title' => $titre, 'body' => $corps],
                        'data' => array_map('strval', $donnees), // FCM n'accepte que des chaînes
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning('FCM : envoi impossible', ['erreur' => $e->getMessage()]);

            return false;
        }

        if ($reponse->failed()) {
            Log::warning('FCM : refus', ['statut' => $reponse->status(), 'corps' => $reponse->body()]);
        }

        return $reponse->successful();
    }

    private function jetonAcces(array $compte): string
    {
        return Cache::remember('fcm_jeton_acces', 3000, function () use ($compte) {
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $maintenant = time();
            $entete = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $contenu = $b64(json_encode([
                'iss' => $compte['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $maintenant,
                'exp' => $maintenant + 3600,
            ]));
            openssl_sign("$entete.$contenu", $signature, $compte['private_key'], 'sha256WithRSAEncryption');
            $jwt = "$entete.$contenu.".$b64($signature);

            return Http::asForm()->timeout(5)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ])->throw()->json('access_token');
        });
    }
}
