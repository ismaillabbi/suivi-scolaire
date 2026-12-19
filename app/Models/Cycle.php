<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;

class Cycle extends Model
{
    protected $fillable = ['nom', 'note_max'];

    public function annees(): HasMany
    {
        return $this->hasMany(Annee::class);
    }

    // Les trois cycles de base sont traduits ; un nom ajouté par l'administration s'affiche tel quel.
    public function libelle(): string
    {
        return Lang::has('app.cycle.'.$this->nom) ? __('app.cycle.'.$this->nom) : $this->nom;
    }
}
