<?php

namespace Database\Seeders;

use App\Models\Absence;
use App\Models\Annee;
use App\Models\Annonce;
use App\Models\Classe;
use App\Models\Conversation;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Note;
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

        $t1 = Periode::create(['nom' => 'الفصل الأول', 'date_debut' => '2026-09-21', 'date_fin' => '2026-12-17', 'annee_scolaire' => '2026/2027']);
        Periode::create(['nom' => 'الفصل الثاني', 'date_debut' => '2027-01-04', 'date_fin' => '2027-03-18', 'annee_scolaire' => '2026/2027']);

        // Notes de démonstration en mathématiques : un devoir publié, un examen pas encore publié.
        $maths = Matiere::where('nom', 'الرياضيات')->value('id');
        $devoir = Evaluation::create(['type' => 'devoir', 'date' => '2026-11-10', 'classe_id' => $classe->id, 'matiere_id' => $maths, 'periode_id' => $t1->id, 'publiee' => true]);
        $examen = Evaluation::create(['type' => 'examen', 'date' => '2026-12-08', 'classe_id' => $classe->id, 'matiere_id' => $maths, 'periode_id' => $t1->id]);
        foreach ($classe->eleves as $i => $eleve) {
            Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $devoir->id, 'valeur' => [15.5, 12, 17.25][$i] ?? 10]);
            Note::create(['eleve_id' => $eleve->id, 'evaluation_id' => $examen->id, 'valeur' => [14, 11.5, 16][$i] ?? 10]);
        }

        // Une absence en attente de justification (comme si le parent l'avait envoyée depuis l'application).
        Absence::create(['eleve_id' => $classe->eleves->first()->id, 'date' => '2026-12-16', 'heure_debut' => '08:00', 'heure_fin' => '09:00',
            'matiere_id' => $maths, 'enseignant_id' => $prof->id, 'statut' => 'en_attente', 'motif' => 'كان مريضا وزار الطبيب.']);
        // Une absence pas encore justifiée, que le parent peut justifier depuis l'application.
        Absence::create(['eleve_id' => $classe->eleves->first()->id, 'date' => '2026-12-17', 'heure_debut' => '10:00', 'heure_fin' => '11:00',
            'matiere_id' => $maths, 'enseignant_id' => $prof->id, 'statut' => 'non_justifiee']);

        // Étape 8 : une conversation de démonstration et une annonce pour toute l'école.
        $conversation = Conversation::create(['parent_id' => $parent->id, 'interlocuteur_id' => $prof->id, 'eleve_id' => $classe->eleves->first()->id]);
        $conversation->messages()->create(['expediteur_id' => $parent->id, 'contenu' => 'السلام عليكم أستاذة، كيف حال أمين في الرياضيات؟', 'date_envoi' => now()->subHours(3)]);
        $conversation->messages()->create(['expediteur_id' => $prof->id, 'contenu' => 'وعليكم السلام، أمين مجتهد، فقط يحتاج مراجعة الكسور.', 'date_envoi' => now()->subHours(2)]);
        Annonce::create(['titre' => 'عطلة الشتاء', 'contenu' => 'تستأنف الدراسة يوم الأحد 4 جانفي 2027.', 'date_publication' => now()->subDay(),
            'auteur_id' => User::where('role', 'admin')->value('id')]);
    }
}
