<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Historique des notifications d'un utilisateur. L'application mobile les lira,
// et l'envoi push (Firebase) sera ajouté avec l'application Flutter.
class Notification extends Model
{
    public $timestamps = false;

    protected $fillable = ['utilisateur_id', 'type', 'contenu', 'date', 'lu'];

    protected function casts(): array
    {
        return ['date' => 'datetime', 'lu' => 'boolean'];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}
