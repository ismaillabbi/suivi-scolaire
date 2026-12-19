<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Conversation privée entre un parent et un membre de l'école (administration ou enseignant), à propos d'un élève.
class Conversation extends Model
{
    protected $fillable = ['parent_id', 'interlocuteur_id', 'eleve_id'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function interlocuteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interlocuteur_id');
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('date_envoi')->orderBy('id');
    }

    public function participe(User $utilisateur): bool
    {
        return in_array($utilisateur->id, [$this->parent_id, $this->interlocuteur_id], true);
    }

    // L'autre participant de la conversation.
    public function autre(User $utilisateur): User
    {
        return $utilisateur->id === $this->parent_id ? $this->interlocuteur : $this->parent;
    }

    public function nonLusPour(User $utilisateur): int
    {
        return $this->messages()->where('lu', false)->where('expediteur_id', '!=', $utilisateur->id)->count();
    }
}
