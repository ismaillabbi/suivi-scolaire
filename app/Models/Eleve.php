<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Eleve extends Model
{
    protected $fillable = ['nom', 'prenom', 'date_naissance', 'classe_id'];

    protected function casts(): array
    {
        return ['date_naissance' => 'date'];
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_eleve', 'eleve_id', 'parent_id')->withPivot('lien');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function nomComplet(): string
    {
        return $this->prenom.' '.$this->nom;
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }
}
