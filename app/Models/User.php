<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    // Pas de trait Notifiable : notre table "notifications" a sa propre structure (voir App\Models\Notification).
    use HasFactory;

    // Le modèle garde le nom User (attendu par Laravel) mais lit la table "utilisateurs".
    protected $table = 'utilisateurs';

    protected $fillable = ['nom', 'prenom', 'email', 'telephone', 'password', 'role', 'langue', 'token_fcm'];

    protected $hidden = ['password', 'remember_token'];

    // Parent : ses enfants, via la table pivot parent_eleve (avec le lien : père, mère, tuteur).
    public function enfants(): BelongsToMany
    {
        return $this->belongsToMany(Eleve::class, 'parent_eleve', 'parent_id', 'eleve_id')->withPivot('lien');
    }

    // Enseignant : les couples (classe, matière) qu'il enseigne.
    public function enseignements(): HasMany
    {
        return $this->hasMany(Enseignement::class, 'enseignant_id');
    }

    public function notifs(): HasMany
    {
        return $this->hasMany(Notification::class, 'utilisateur_id');
    }

    public function nomComplet(): string
    {
        return $this->prenom.' '.$this->nom;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // le mot de passe est haché automatiquement
        ];
    }
}
