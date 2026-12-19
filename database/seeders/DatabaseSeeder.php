<?php

namespace Database\Seeders;

use App\Models\Annee;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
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
        $prof = User::create(['nom' => 'Benali', 'prenom' => 'Karima', 'email' => 'prof@ecole.dz', 'password' => 'password', 'role' => 'enseignant', 'langue' => 'fr']);
        $parent = User::create(['nom' => 'Mansouri', 'prenom' => 'Mohamed', 'email' => 'parent@ecole.dz', 'telephone' => '0550123456', 'password' => 'password', 'role' => 'parent', 'langue' => 'ar']);

        $primaire = Cycle::create(['nom' => 'primaire', 'note_max' => 10]);
        $moyen = Cycle::create(['nom' => 'moyen', 'note_max' => 20]);
        Cycle::create(['nom' => 'secondaire', 'note_max' => 20]);

        $annee5 = Annee::create(['nom' => '5AP', 'cycle_id' => $primaire->id]);
        $annee4 = Annee::create(['nom' => '4AM', 'cycle_id' => $moyen->id]);
        Classe::create(['nom' => '5AP-1', 'annee_id' => $annee5->id, 'annee_scolaire' => '2026/2027']);
        $classe = Classe::create(['nom' => '4AM-2', 'annee_id' => $annee4->id, 'annee_scolaire' => '2026/2027']);

        foreach (['اللغة العربية' => 5, 'الرياضيات' => 4, 'اللغة الفرنسية' => 3, 'العلوم الفيزيائية' => 2] as $nom => $coefficient) {
            $matiere = Matiere::create(['nom' => $nom]);
            $annee4->matieres()->attach($matiere->id, ['coefficient' => $coefficient]);
        }

        // Quelques élèves de 4AM-2 ; le parent de démonstration a deux enfants.
        foreach ([['Mansouri', 'Amine', '2012-03-14'], ['Mansouri', 'Sara', '2012-11-02'], ['Hamdi', 'Yacine', '2012-06-25']] as [$nom, $prenom, $naissance]) {
            $eleve = Eleve::create(['nom' => $nom, 'prenom' => $prenom, 'date_naissance' => $naissance, 'classe_id' => $classe->id]);
            if ($nom === 'Mansouri') {
                $eleve->parents()->attach($parent->id, ['lien' => 'pere']);
            }
        }

        // L'enseignante de démonstration enseigne les mathématiques en 4AM-2.
        Enseignement::create(['enseignant_id' => $prof->id, 'classe_id' => $classe->id, 'matiere_id' => Matiere::where('nom', 'الرياضيات')->value('id')]);

        Periode::create(['nom' => 'الفصل الأول', 'date_debut' => '2026-09-21', 'date_fin' => '2026-12-17', 'annee_scolaire' => '2026/2027']);
    }
}
