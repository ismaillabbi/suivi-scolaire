<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Annee extends Model
{
    protected $fillable = ['nom', 'cycle_id'];

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    // Classe d'association "Programme" : matières de l'année avec leur coefficient.
    public function matieres(): BelongsToMany
    {
        return $this->belongsToMany(Matiere::class, 'programme')->withPivot('coefficient');
    }
}
