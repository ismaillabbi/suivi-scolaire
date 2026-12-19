<?php

namespace Tests\Feature;

use App\Models\Annee;
use App\Models\Cycle;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StructureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_l_admin_construit_la_structure_complete(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/cycles', ['nom' => 'moyen', 'note_max' => 20])->assertSessionHasNoErrors();
        $cycle = Cycle::first();

        $this->post('/admin/annees', ['nom' => '4AM', 'cycle_id' => $cycle->id])->assertSessionHasNoErrors();
        $annee = Annee::first();

        $this->post('/admin/classes', ['nom' => '4AM-2', 'annee_id' => $annee->id, 'annee_scolaire' => '2026/2027'])
            ->assertSessionHasNoErrors();
        $this->post('/admin/matieres', ['nom' => 'Mathématiques'])->assertSessionHasNoErrors();
        $matiere = Matiere::first();

        $this->post('/admin/programme', ['annee_id' => $annee->id, 'matiere_id' => $matiere->id, 'coefficient' => 4])
            ->assertSessionHasNoErrors();
        $this->post('/admin/periodes', ['nom' => 'Trimestre 1', 'date_debut' => '2026-09-21', 'date_fin' => '2026-12-17', 'annee_scolaire' => '2026/2027'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('classes', ['nom' => '4AM-2', 'annee_id' => $annee->id]);
        $this->assertDatabaseHas('programme', ['annee_id' => $annee->id, 'matiere_id' => $matiere->id, 'coefficient' => 4]);
        $this->assertDatabaseCount('periodes', 1);
    }

    public function test_changer_un_coefficient_ne_cree_pas_de_doublon(): void
    {
        $this->actingAs($this->admin);
        $annee = Annee::create(['nom' => '4AM', 'cycle_id' => Cycle::create(['nom' => 'moyen', 'note_max' => 20])->id]);
        $matiere = Matiere::create(['nom' => 'Arabe']);

        $this->post('/admin/programme', ['annee_id' => $annee->id, 'matiere_id' => $matiere->id, 'coefficient' => 4]);
        $this->post('/admin/programme', ['annee_id' => $annee->id, 'matiere_id' => $matiere->id, 'coefficient' => 5]);

        $this->assertDatabaseCount('programme', 1);
        $this->assertDatabaseHas('programme', ['coefficient' => 5]);
    }

    public function test_les_donnees_invalides_sont_refusees(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/cycles', ['nom' => '', 'note_max' => 15])->assertSessionHasErrors(['nom', 'note_max']);
        $this->post('/admin/classes', ['nom' => 'X', 'annee_id' => 999, 'annee_scolaire' => '2026'])
            ->assertSessionHasErrors(['annee_id', 'annee_scolaire']);
        $this->post('/admin/periodes', ['nom' => 'T1', 'date_debut' => '2026-12-17', 'date_fin' => '2026-09-21', 'annee_scolaire' => '2026/2027'])
            ->assertSessionHasErrors('date_fin');
    }

    public function test_un_cycle_qui_a_des_annees_ne_peut_pas_etre_supprime(): void
    {
        $this->actingAs($this->admin);
        $cycle = Cycle::create(['nom' => 'moyen', 'note_max' => 20]);
        Annee::create(['nom' => '4AM', 'cycle_id' => $cycle->id]);

        $this->delete('/admin/cycles/'.$cycle->id)->assertSessionHas('erreur');
        $this->assertDatabaseHas('cycles', ['id' => $cycle->id]);
    }

    public function test_les_pages_de_la_structure_s_affichent_dans_les_trois_langues(): void
    {
        foreach (['ar', 'fr', 'en'] as $langue) {
            $this->admin->update(['langue' => $langue]);
            foreach (['cycles', 'annees', 'classes', 'matieres', 'programme', 'periodes'] as $page) {
                $this->actingAs($this->admin)->get('/admin/'.$page)->assertOk();
            }
        }
    }
}
