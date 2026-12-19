<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Compte administrateur de démonstration (changer le mot de passe en production).
        User::create([
            'nom' => 'Admin',
            'prenom' => 'Ecole',
            'email' => 'admin@ecole.dz',
            'password' => 'password',
            'role' => 'admin',
            'langue' => 'ar',
        ]);

        // Les trois cycles et leur barème.
        DB::table('cycles')->insert([
            ['nom' => 'primaire', 'note_max' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'moyen', 'note_max' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'secondaire', 'note_max' => 20, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
