<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Clé primaire composée (eleve_id, evaluation_id) : pas d'identifiant auto-incrémenté.
// On enregistre avec updateOrInsert / upsert sur ces deux colonnes.
class Note extends Model
{
    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['eleve_id', 'evaluation_id', 'valeur'];

    protected function casts(): array
    {
        return ['valeur' => 'float'];
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
