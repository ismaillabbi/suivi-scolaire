<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(string $role, string $langue = 'ar'): User
    {
        return User::factory()->create(['role' => $role, 'langue' => $langue, 'email' => $role.'@ecole.dz']);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_l_admin_arrive_sur_le_tableau_de_bord(): void
    {
        $this->utilisateur('admin');

        $this->post('/connexion', ['email' => 'admin@ecole.dz', 'password' => 'password'])
            ->assertRedirect(route('admin.tableau'));
        $this->assertAuthenticated();
    }

    public function test_l_enseignant_arrive_sur_son_espace(): void
    {
        $this->utilisateur('enseignant');

        $this->post('/connexion', ['email' => 'enseignant@ecole.dz', 'password' => 'password'])
            ->assertRedirect(route('enseignant.accueil'));
    }

    public function test_un_mauvais_mot_de_passe_est_refuse(): void
    {
        $this->utilisateur('admin');

        $this->post('/connexion', ['email' => 'admin@ecole.dz', 'password' => 'faux'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_un_parent_ne_peut_pas_entrer_dans_l_espace_web(): void
    {
        $this->utilisateur('parent');

        $this->post('/connexion', ['email' => 'parent@ecole.dz', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_un_enseignant_ne_peut_pas_ouvrir_l_administration(): void
    {
        $this->actingAs($this->utilisateur('enseignant'))->get('/admin/cycles')->assertForbidden();
    }

    public function test_le_mot_de_passe_est_hache_en_base(): void
    {
        $admin = $this->utilisateur('admin');

        $this->assertNotSame('password', $admin->getRawOriginal('password'));
    }

    public function test_la_page_suit_la_langue_du_compte(): void
    {
        $this->actingAs($this->utilisateur('admin', 'fr'))->get('/admin')
            ->assertSee('dir="ltr"', false)->assertSee('Tableau de bord');

        $this->actingAs($this->utilisateur('enseignant', 'ar'))->get('/enseignant')
            ->assertSee('dir="rtl"', false)->assertSee('أقسامي');
    }

    public function test_changer_de_langue_est_enregistre_dans_le_compte(): void
    {
        $admin = $this->utilisateur('admin', 'ar');

        $this->actingAs($admin)->get('/langue/en');

        $this->assertSame('en', $admin->fresh()->langue);
    }
}
