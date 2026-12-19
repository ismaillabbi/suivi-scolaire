<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Notification;

// Crée une notification pour chaque parent d'un élève, dans la langue choisie par ce parent.
// Étape suivante (application Flutter) : envoyer aussi un push Firebase à partir d'ici.
class Notificateur
{
    public function parentsDe(Eleve $eleve, string $type, string $cle, array $parametres = []): int
    {
        $eleve->loadMissing('parents');
        foreach ($eleve->parents as $parent) {
            Notification::create([
                'utilisateur_id' => $parent->id,
                'type' => $type,
                'contenu' => __($cle, $parametres + ['eleve' => $eleve->prenom], $parent->langue),
                'date' => now(),
            ]);
        }

        return $eleve->parents->count();
    }
}
