<?php

namespace Tests\Feature;

use App\Services\Firebase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// Le service d'envoi des notifications push, testé sans réseau (Http::fake).
class FirebaseTest extends TestCase
{
    public function test_sans_fichier_de_cle_rien_n_est_envoye(): void
    {
        config(['services.firebase.credentials' => null]);
        Http::fake();
        $this->assertFalse(app(Firebase::class)->envoyer('jeton', 'Titre', 'Texte'));
        Http::assertNothingSent();
    }

    public function test_envoi_avec_un_compte_de_service(): void
    {
        // Clé RSA générée pour le test : on simule le fichier JSON téléchargé depuis Firebase.
        $cle = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($cle, $pem);
        $fichier = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($fichier, json_encode(['project_id' => 'ecole-test', 'client_email' => 'x@ecole-test.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['services.firebase.credentials' => $fichier]);
        cache()->forget('fcm_jeton_acces');

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'jeton-google', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/ecole-test/messages/1']),
        ]);

        $this->assertTrue(app(Firebase::class)->envoyer('telephone-123', 'Absence', 'Amine absent', ['eleve_id' => 5]));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'fcm.googleapis.com/v1/projects/ecole-test/messages:send')
            && $r->hasHeader('Authorization', 'Bearer jeton-google')
            && $r['message']['token'] === 'telephone-123'
            && $r['message']['data']['eleve_id'] === '5');
        unlink($fichier);
    }
}
