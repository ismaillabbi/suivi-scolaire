<?php

namespace Tests\Feature;

use App\Models\Annee;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Periode;
use App\Models\User;
use App\Services\CalculMoyennes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $prof;

    private User $parent;

    private Classe $classe;

    private Matiere $maths;

    private Matiere $arabe;

    private Periode $periode;

    private Eleve $amine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->prof = User::factory()->create(['role' => 'enseignant']);
        $this->parent = User::factory()->create(['role' => 'parent', 'langue' => 'fr']);
        $annee = Annee::create(['nom' => '4AM', 'cycle_id' => Cycle::create(['nom' => 'moyen', 'note_max' => 20])->id]);
        $this->classe = Classe::create(['nom' => '4AM-2', 'annee_id' => $annee->id, 'annee_scolaire' => '2026/2027']);
        $this->maths = Matiere::create(['nom' => 'Mathématiques']);
        $this->arabe = Matiere::create(['nom' => 'Arabe']);
        $annee->matieres()->attach([$this->maths->id => ['coefficient' => 4], $this->arabe->id => ['coefficient' => 5]]);
        Enseignement::create(['enseignant_id' => $this->prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id]);
        $this->periode = Periode::create(['nom' => 'T1', 'date_debut' => '2026-09-21', 'date_fin' => '2026-12-17', 'annee_scolaire' => '2026/2027']);
        $this->amine = Eleve::create(['nom' => 'Mansouri', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);
        $this->amine->parents()->attach($this->parent->id, ['lien' => 'pere']);
    }

    private function evaluation(Matiere $matiere, string $type = 'devoir', bool $publiee = false): Evaluation
    {
        return Evaluation::create(['type' => $type, 'date' => '2026-11-10', 'classe_id' => $this->classe->id, 'matiere_id' => $matiere->id, 'periode_id' => $this->periode->id, 'publiee' => $publiee]);
    }

    public function test_l_enseignant_cree_une_evaluation_et_saisit_les_notes(): void
    {
        $this->actingAs($this->prof)->post('/enseignant/evaluations', [
            'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id, 'periode_id' => $this->periode->id, 'type' => 'devoir', 'date' => '2026-11-10',
        ])->assertRedirect();
        $evaluation = Evaluation::first();

        $this->actingAs($this->prof)->put("/enseignant/evaluations/{$evaluation->id}/notes", ['notes' => [$this->amine->id => '15.5']])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('notes', ['eleve_id' => $this->amine->id, 'evaluation_id' => $evaluation->id, 'valeur' => 15.5]);

        // Corriger la note ne crée pas de doublon (clé composée).
        $this->actingAs($this->prof)->put("/enseignant/evaluations/{$evaluation->id}/notes", ['notes' => [$this->amine->id => '16']]);
        $this->assertSame(1, Note::count());
        $this->assertEquals(16, Note::first()->valeur);
    }

    public function test_une_note_hors_bareme_est_refusee(): void
    {
        $evaluation = $this->evaluation($this->maths);

        $this->actingAs($this->prof)->put("/enseignant/evaluations/{$evaluation->id}/notes", ['notes' => [$this->amine->id => '21']])
            ->assertSessionHasErrors();
        $this->assertSame(0, Note::count());
    }

    public function test_l_enseignant_ne_note_pas_une_matiere_qui_n_est_pas_la_sienne(): void
    {
        $evaluation = $this->evaluation($this->arabe);

        $this->actingAs($this->prof)->get("/enseignant/evaluations/{$evaluation->id}/notes")->assertForbidden();
        $this->actingAs($this->prof)->put("/enseignant/evaluations/{$evaluation->id}/notes", ['notes' => [$this->amine->id => '10']])->assertForbidden();
    }

    public function test_publier_notifie_les_parents_dans_leur_langue_et_fige_les_notes(): void
    {
        $evaluation = $this->evaluation($this->maths);
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $evaluation->id, 'valeur' => 15.5]);

        $this->actingAs($this->admin)->post("/admin/evaluations/{$evaluation->id}/publier");
        $this->actingAs($this->admin)->post("/admin/evaluations/{$evaluation->id}/publier"); // deuxième clic : pas de doublon

        $this->assertTrue($evaluation->fresh()->publiee);
        $this->assertSame(1, Notification::count());
        $this->assertSame('Nouvelle note pour Amine en Mathématiques : 15.5 sur 20', Notification::first()->contenu);

        $this->actingAs($this->prof)->put("/enseignant/evaluations/{$evaluation->id}/notes", ['notes' => [$this->amine->id => '20']])
            ->assertSessionHas('erreur');
        $this->assertEquals(15.5, Note::first()->valeur);
    }

    public function test_moyennes_ponderees_avec_examen_double_et_coefficients(): void
    {
        // Maths : devoir 12 (poids 1) + examen 15 (poids 2) => (12 + 30) / 3 = 14
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $this->evaluation($this->maths, 'devoir', true)->id, 'valeur' => 12]);
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $this->evaluation($this->maths, 'examen', true)->id, 'valeur' => 15]);
        // Arabe : devoir 10 => 10
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $this->evaluation($this->arabe, 'devoir', true)->id, 'valeur' => 10]);
        // Une note non publiée ne compte pas.
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $this->evaluation($this->arabe, 'examen', false)->id, 'valeur' => 20]);

        $resultat = app(CalculMoyennes::class)->pourEleve($this->amine, $this->periode);

        $parMatiere = $resultat['matieres']->keyBy(fn ($m) => $m['matiere']->nom);
        $this->assertEquals(14, $parMatiere['Mathématiques']['moyenne']);
        $this->assertEquals(10, $parMatiere['Arabe']['moyenne']);
        // Générale : (14 × 4 + 10 × 5) / (4 + 5) = 106 / 9 = 11.78
        $this->assertEquals(11.78, $resultat['generale']);
    }

    public function test_les_pages_des_notes_s_affichent_dans_les_trois_langues(): void
    {
        $evaluation = $this->evaluation($this->maths);
        foreach (['ar', 'fr', 'en'] as $langue) {
            $this->prof->update(['langue' => $langue]);
            $this->admin->update(['langue' => $langue]);
            $this->actingAs($this->prof)->get('/enseignant/notes')->assertOk();
            $this->actingAs($this->prof)->get("/enseignant/evaluations/{$evaluation->id}/notes")->assertOk();
            foreach (['/admin/evaluations', "/admin/evaluations/{$evaluation->id}", '/admin/releve', '/admin'] as $page) {
                $this->actingAs($this->admin)->get($page)->assertOk();
            }
        }
    }
}
