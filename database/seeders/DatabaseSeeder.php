<?php

namespace Database\Seeders;

use App\Models\Annee;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Matiere;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Database\Seeder;

// Données de démonstration : comptes de test et un petit exemple de structure.
// Les coefficients sont des exemples ; l'administration les règle selon le programme officiel.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['nom' => 'Admin', 'prenom' => 'Ecole', 'email' => 'admin@ecole.dz', 'password' => 'password', 'role' => 'admin', 'langue' => 'ar']);
        User::create(['nom' => 'Benali', 'prenom' => 'Karima', 'email' => 'prof@ecole.dz', 'password' => 'password', 'role' => 'enseignant', 'langue' => 'fr']);

        $primaire = Cycle::create(['nom' => 'primaire', 'note_max' => 10]);
        $moyen = Cycle::create(['nom' => 'moyen', 'note_max' => 20]);
        Cycle::create(['nom' => 'secondaire', 'note_max' => 20]);

        $annee5 = Annee::create(['nom' => '5AP', 'cycle_id' => $primaire->id]);
        $annee4 = Annee::create(['nom' => '4AM', 'cycle_id' => $moyen->id]);
        Classe::create(['nom' => '5AP-1', 'annee_id' => $annee5->id, 'annee_scolaire' => '2026/2027']);
        Classe::create(['nom' => '4AM-2', 'annee_id' => $annee4->id, 'annee_scolaire' => '2026/2027']);

        foreach (['اللغة العربية' => 5, 'الرياضيات' => 4, 'اللغة الفرنسية' => 3, 'العلوم الفيزيائية' => 2] as $nom => $coefficient) {
            $matiere = Matiere::create(['nom' => $nom]);
            $annee4->matieres()->attach($matiere->id, ['coefficient' => $coefficient]);
        }

        Periode::create(['nom' => 'الفصل الأول', 'date_debut' => '2026-09-21', 'date_fin' => '2026-12-17', 'annee_scolaire' => '2026/2027']);
    }
}
