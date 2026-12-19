<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    // Poids d'une évaluation dans la moyenne de la matière (choix par défaut, modifiable ici).
    public const POIDS = ['devoir' => 1, 'examen' => 2];

    protected $fillable = ['type', 'date', 'classe_id', 'matiere_id', 'periode_id', 'publiee'];

    protected function casts(): array
    {
        return ['date' => 'date', 'publiee' => 'boolean'];
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    // Barème de la classe : 10 au primaire, 20 ailleurs (réglé dans le cycle).
    public function noteMax(): int
    {
        return $this->classe->annee->cycle->note_max;
    }
}
