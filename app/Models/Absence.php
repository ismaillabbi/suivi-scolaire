<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends Model
{
    public const STATUTS = ['non_justifiee', 'en_attente', 'justifiee', 'refusee'];

    protected $fillable = ['eleve_id', 'date', 'heure_debut', 'heure_fin', 'matiere_id', 'enseignant_id', 'statut', 'motif', 'justificatif'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    // Heures sans les secondes, ex : 08:00 - 09:00
    public function seance(): string
    {
        return substr($this->heure_debut, 0, 5).' - '.substr($this->heure_fin, 0, 5);
    }
}
