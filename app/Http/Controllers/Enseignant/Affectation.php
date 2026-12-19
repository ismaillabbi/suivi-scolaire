<?php

namespace App\Http\Controllers\Enseignant;

use App\Models\Enseignement;
use App\Models\User;

// Vérification commune : l'enseignant n'agit que sur les classes et matières qui lui sont affectées.
trait Affectation
{
    protected function verifierAffectation(User $enseignant, int $classeId, int $matiereId): void
    {
        abort_unless(
            Enseignement::cle($enseignant->id, $classeId, $matiereId)->exists(),
            403
        );
    }
}
