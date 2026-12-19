<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // Le modèle garde le nom User (attendu par Laravel) mais lit la table "utilisateurs".
    protected $table = 'utilisateurs';

    protected $fillable = ['nom', 'prenom', 'email', 'telephone', 'password', 'role', 'langue', 'token_fcm'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // le mot de passe est haché automatiquement
        ];
    }
}
