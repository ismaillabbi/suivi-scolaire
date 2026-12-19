<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

// Envoi d'un message, utilisé par le site (personnel) et par l'API (parents).
class Messagerie
{
    public function __construct(private Notificateur $notificateur) {}

    public function envoyer(Conversation $conversation, User $expediteur, string $contenu): Message
    {
        $message = $conversation->messages()->create([
            'expediteur_id' => $expediteur->id,
            'contenu' => $contenu,
            'date_envoi' => now(),
        ]);
        $conversation->touch(); // la conversation remonte en haut de la liste

        // Le destinataire est prévenu (push seulement s'il a l'application, donc pour les parents).
        $this->notificateur->utilisateur($conversation->autre($expediteur), 'message', 'app.notif.message',
            ['nom' => $expediteur->nomComplet(), 'eleve' => $conversation->eleve->prenom], ['conversation_id' => $conversation->id]);

        return $message;
    }
}
