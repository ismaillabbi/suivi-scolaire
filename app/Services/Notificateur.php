<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Notification;
use App\Models\User;

// Point unique pour prévenir un utilisateur :
// 1) on enregistre la notification (historique visible dans l'application),
// 2) on envoie un push Firebase si son téléphone est enregistré.
// Le texte est écrit dans la langue choisie par le destinataire.
class Notificateur
{
    public function __construct(private Firebase $firebase) {}

    public function parentsDe(Eleve $eleve, string $type, string $cle, array $parametres = []): int
    {
        $eleve->loadMissing('parents');
        foreach ($eleve->parents as $parent) {
            $this->utilisateur($parent, $type, $cle, $parametres + ['eleve' => $eleve->prenom], ['eleve_id' => $eleve->id]);
        }

        return $eleve->parents->count();
    }

    public function utilisateur(User $destinataire, string $type, string $cle, array $parametres = [], array $donnees = []): Notification
    {
        $contenu = __($cle, $parametres, $destinataire->langue);
        $notification = Notification::create([
            'utilisateur_id' => $destinataire->id,
            'type' => $type,
            'contenu' => $contenu,
            'date' => now(),
        ]);

        if ($destinataire->token_fcm) {
            $this->firebase->envoyer(
                $destinataire->token_fcm,
                __('app.notif_titre.'.$type, [], $destinataire->langue),
                $contenu,
                $donnees + ['type' => $type, 'notification_id' => $notification->id]
            );
        }

        return $notification;
    }
}
