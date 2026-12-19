<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classe extends Model
{
    protected $fillable = ['nom', 'filiere', 'annee_scolaire', 'annee_id'];

    public function annee(): BelongsTo
    {
        return $this->belongsTo(Annee::class);
    }

    public function eleves(): HasMany
    {
        return $this->hasMany(Eleve::class);
    }
}
