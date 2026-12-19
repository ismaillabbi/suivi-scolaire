<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Annonce à sens unique (pas de commentaires). Cible : toute l'école, un cycle ou une classe.
class Annonce extends Model
{
    protected $fillable = ['titre', 'contenu', 'date_publication', 'auteur_id', 'cycle_id', 'classe_id'];

    protected function casts(): array
    {
        return ['date_publication' => 'datetime'];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    // Annonces visibles par un parent : toute l'école, le cycle ou la classe d'un de ses enfants.
    public function scopeVisiblesPour(Builder $requete, User $parent): Builder
    {
        $enfants = $parent->enfants()->with('classe.annee')->get();
        $classes = $enfants->pluck('classe_id')->unique();
        $cycles = $enfants->map(fn ($e) => $e->classe->annee->cycle_id)->unique();

        return $requete->where(function ($q) use ($classes, $cycles) {
            $q->where(fn ($t) => $t->whereNull('cycle_id')->whereNull('classe_id'))
                ->orWhereIn('classe_id', $classes)
                ->orWhere(fn ($c) => $c->whereNull('classe_id')->whereIn('cycle_id', $cycles));
        });
    }

    public function cible(): string
    {
        return $this->classe?->nom ?? $this->cycle?->libelle() ?? __('app.toute_ecole');
    }
}
