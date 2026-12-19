<?php

namespace Tests\Feature;

use App\Models\Annee;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComptesElevesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Classe $classe;

    private Matiere $maths;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $annee = Annee::create(['nom' => '4AM', 'cycle_id' => Cycle::create(['nom' => 'moyen', 'note_max' => 20])->id]);
        $this->classe = Classe::create(['nom' => '4AM-2', 'annee_id' => $annee->id, 'annee_scolaire' => '2026/2027']);
        $this->maths = Matiere::create(['nom' => 'Mathématiques']);
        $annee->matieres()->attach($this->maths->id, ['coefficient' => 4]);
    }

    private function compte(array $plus = []): array
    {
        return array_merge(['nom' => 'Benali', 'prenom' => 'Karima', 'email' => 'k.benali@ecole.dz', 'telephone' => '0550123456',
            'role' => 'enseignant', 'langue' => 'fr', 'password' => 'motdepasse1'], $plus);
    }

    public function test_l_admin_cree_un_compte_qui_peut_se_connecter(): void
    {
        $this->actingAs($this->admin)->post('/admin/comptes', $this->compte())->assertSessionHasNoErrors();
        $prof = User::where('email', 'k.benali@ecole.dz')->first();

        $this->assertTrue(Hash::check('motdepasse1', $prof->password)); // haché, pas en clair
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => 'k.benali@ecole.dz', 'password' => 'motdepasse1'])->assertRedirect(route('enseignant.accueil'));
    }

    public function test_modifier_sans_mot_de_passe_garde_l_ancien(): void
    {
        $prof = User::factory()->create(['role' => 'enseignant']);
        $ancien = $prof->password;

        $this->actingAs($this->admin)->put('/admin/comptes/'.$prof->id, $this->compte(['email' => $prof->email, 'password' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame($ancien, $prof->fresh()->password);
        $this->assertSame('Benali', $prof->fresh()->nom);
    }

    public function test_les_comptes_invalides_sont_refuses(): void
    {
        User::factory()->create(['email' => 'deja@ecole.dz']);

        $this->actingAs($this->admin)
            ->post('/admin/comptes', $this->compte(['email' => 'deja@ecole.dz', 'telephone' => '12345', 'password' => 'court', 'role' => 'directeur']))
            ->assertSessionHasErrors(['email', 'telephone', 'password', 'role']);
    }

    public function test_l_admin_ne_peut_pas_se_supprimer_ni_perdre_son_role(): void
    {
        $this->actingAs($this->admin)->delete('/admin/comptes/'.$this->admin->id)->assertSessionHas('erreur');
        $this->actingAs($this->admin)->put('/admin/comptes/'.$this->admin->id, $this->compte(['email' => $this->admin->email, 'role' => 'parent']));

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_ajouter_un_eleve_et_lier_ses_deux_parents(): void
    {
        $pere = User::factory()->create(['role' => 'parent']);
        $mere = User::factory()->create(['role' => 'parent']);

        $this->actingAs($this->admin)->post('/admin/eleves', ['nom' => 'Benali', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id])
            ->assertSessionHasNoErrors();
        $eleve = Eleve::first();
        $this->post("/admin/eleves/{$eleve->id}/parents", ['parent_id' => $pere->id, 'lien' => 'pere']);
        $this->post("/admin/eleves/{$eleve->id}/parents", ['parent_id' => $mere->id, 'lien' => 'mere']);

        $this->assertEqualsCanonicalizing([$pere->id, $mere->id], $eleve->parents()->pluck('id')->all());
        $this->assertSame([$eleve->id], $pere->enfants()->pluck('eleves.id')->all());
    }

    public function test_seul_un_compte_parent_peut_etre_lie_comme_parent(): void
    {
        $prof = User::factory()->create(['role' => 'enseignant']);
        $eleve = Eleve::create(['nom' => 'Benali', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);

        $this->actingAs($this->admin)->post("/admin/eleves/{$eleve->id}/parents", ['parent_id' => $prof->id, 'lien' => 'pere'])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_supprimer_un_eleve_supprime_ses_liens_mais_pas_le_parent(): void
    {
        $pere = User::factory()->create(['role' => 'parent']);
        $eleve = Eleve::create(['nom' => 'Benali', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);
        $eleve->parents()->attach($pere->id, ['lien' => 'pere']);

        $this->actingAs($this->admin)->delete('/admin/eleves/'.$eleve->id);

        $this->assertDatabaseCount('parent_eleve', 0);
        $this->assertDatabaseHas('utilisateurs', ['id' => $pere->id]);
    }

    public function test_affecter_un_enseignant_et_le_voir_dans_son_espace(): void
    {
        $prof = User::factory()->create(['role' => 'enseignant', 'langue' => 'fr']);

        $this->actingAs($this->admin)->post('/admin/enseignements', ['enseignant_id' => $prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($prof)->get('/enseignant')->assertSee('4AM-2')->assertSee('Mathématiques');
    }

    public function test_une_matiere_hors_programme_est_refusee(): void
    {
        $prof = User::factory()->create(['role' => 'enseignant']);
        $sport = Matiere::create(['nom' => 'Sport']); // pas dans le programme de 4AM

        $this->actingAs($this->admin)->post('/admin/enseignements', ['enseignant_id' => $prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $sport->id])
            ->assertSessionHasErrors('matiere_id');
    }

    public function test_un_nouvel_enseignant_remplace_l_ancien_pour_la_meme_matiere(): void
    {
        [$ancien, $nouveau] = User::factory()->count(2)->create(['role' => 'enseignant']);
        $this->actingAs($this->admin);
        foreach ([$ancien, $nouveau] as $prof) {
            $this->post('/admin/enseignements', ['enseignant_id' => $prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id]);
        }

        $this->assertSame(1, Enseignement::count());
        $this->assertSame($nouveau->id, Enseignement::first()->enseignant_id);

        $this->delete("/admin/enseignements/{$nouveau->id}/{$this->classe->id}/{$this->maths->id}");
        $this->assertSame(0, Enseignement::count());
    }

    public function test_les_nouvelles_pages_s_affichent_dans_les_trois_langues(): void
    {
        $eleve = Eleve::create(['nom' => 'Benali', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);
        foreach (['ar', 'fr', 'en'] as $langue) {
            $this->admin->update(['langue' => $langue]);
            foreach (['/admin/comptes', '/admin/comptes?role=parent', '/admin/eleves', '/admin/eleves/'.$eleve->id.'/edit', '/admin/enseignements', '/admin/comptes/'.$this->admin->id.'/edit'] as $page) {
                $this->actingAs($this->admin)->get($page)->assertOk();
            }
        }
    }
}
