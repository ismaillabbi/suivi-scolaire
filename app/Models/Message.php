<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    public $timestamps = false;

    protected $fillable = ['conversation_id', 'expediteur_id', 'contenu', 'date_envoi', 'lu'];

    protected function casts(): array
    {
        return ['date_envoi' => 'datetime', 'lu' => 'boolean'];
    }

    // Nombre total de messages reçus et pas encore lus, dans toutes les conversations de l'utilisateur.
    public static function nonLusPour(User $utilisateur): int
    {
        return static::where('lu', false)->where('expediteur_id', '!=', $utilisateur->id)
            ->whereHas('conversation', fn ($q) => $q->where('parent_id', $utilisateur->id)->orWhere('interlocuteur_id', $utilisateur->id))
            ->count();
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function expediteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expediteur_id');
    }
}
