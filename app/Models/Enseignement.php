<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Un enseignant enseigne une matière dans une classe.
// La table a une clé primaire composée (3 colonnes) : Eloquent ne gère pas ce cas,
// donc on désactive l'incrémentation et on supprime avec une requête explicite.
class Enseignement extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    protected $fillable = ['enseignant_id', 'classe_id', 'matiere_id'];

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public static function cle(int $enseignant, int $classe, int $matiere): Builder
    {
        return static::query()->where(['enseignant_id' => $enseignant, 'classe_id' => $classe, 'matiere_id' => $matiere]);
    }
}
