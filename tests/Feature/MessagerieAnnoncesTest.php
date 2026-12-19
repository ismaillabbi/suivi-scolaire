<?php

namespace Tests\Feature;

use App\Models\Annee;
use App\Models\Annonce;
use App\Models\Classe;
use App\Models\Conversation;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Matiere;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Étapes 8 et 9 : messagerie dans les deux sens, annonces à sens unique, tableaux de bord.
class MessagerieAnnoncesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $prof;

    private User $autreProf;

    private User $parent;

    private User $autreParent;

    private Eleve $amine;

    private Eleve $sara;

    private Classe $classe;

    private Classe $classePrimaire;

    private Cycle $moyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->prof = User::factory()->create(['role' => 'enseignant']);
        $this->autreProf = User::factory()->create(['role' => 'enseignant']);
        $this->parent = User::factory()->create(['role' => 'parent', 'langue' => 'fr']);
        $this->autreParent = User::factory()->create(['role' => 'parent', 'langue' => 'en']);
        $this->moyen = Cycle::create(['nom' => 'moyen', 'note_max' => 20]);
        $primaire = Cycle::create(['nom' => 'primaire', 'note_max' => 10]);
        $this->classe = Classe::create(['nom' => '4AM-2', 'annee_id' => Annee::create(['nom' => '4AM', 'cycle_id' => $this->moyen->id])->id, 'annee_scolaire' => '2026/2027']);
        $this->classePrimaire = Classe::create(['nom' => '5AP-1', 'annee_id' => Annee::create(['nom' => '5AP', 'cycle_id' => $primaire->id])->id, 'annee_scolaire' => '2026/2027']);
        $maths = Matiere::create(['nom' => 'Maths']);
        Enseignement::create(['enseignant_id' => $this->prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $maths->id]);
        $this->amine = Eleve::create(['nom' => 'Mansouri', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);
        $this->sara = Eleve::create(['nom' => 'Mansouri', 'prenom' => 'Sara', 'date_naissance' => '2016-01-10', 'classe_id' => $this->classePrimaire->id]);
        $this->amine->parents()->attach($this->parent->id, ['lien' => 'pere']);
        $this->sara->parents()->attach($this->autreParent->id, ['lien' => 'mere']);
    }

    public function test_le_parent_ecrit_au_professeur_qui_repond(): void
    {
        Sanctum::actingAs($this->parent);
        $id = $this->postJson('/api/conversations', ['eleve_id' => $this->amine->id, 'interlocuteur_id' => $this->prof->id, 'contenu' => 'Bonjour'])
            ->assertCreated()->json('id');

        // Le professeur voit le message non lu sur le site, l'ouvre et répond.
        $this->actingAs($this->prof)->get('/messages')->assertOk()->assertSee($this->parent->nom);
        $this->actingAs($this->prof)->get("/messages/$id")->assertOk()->assertSee('Bonjour');
        $this->actingAs($this->prof)->post("/messages/$id", ['contenu' => 'Bonjour, je vous écoute'])->assertRedirect("/messages/$id");

        // Le parent reçoit une notification dans sa langue et voit la réponse.
        $this->assertTrue(Notification::where('utilisateur_id', $this->parent->id)->where('type', 'message')->where('contenu', 'like', 'Nouveau message de%')->exists());
        Sanctum::actingAs($this->parent);
        $this->getJson('/api/conversations')->assertJsonPath('0.non_lus', 1);
        $this->getJson("/api/conversations/$id")->assertJsonCount(2, 'messages')->assertJsonPath('messages.1.moi', false);
        $this->getJson('/api/conversations')->assertJsonPath('0.non_lus', 0);
    }

    public function test_le_parent_ne_peut_pas_ecrire_a_un_prof_hors_classe(): void
    {
        Sanctum::actingAs($this->parent);
        $this->postJson('/api/conversations', ['eleve_id' => $this->amine->id, 'interlocuteur_id' => $this->autreProf->id, 'contenu' => 'x'])->assertStatus(422);
        $this->postJson('/api/conversations', ['eleve_id' => $this->sara->id, 'interlocuteur_id' => $this->admin->id, 'contenu' => 'x'])->assertForbidden();
    }

    public function test_conversation_d_un_autre_interdite(): void
    {
        $c = Conversation::create(['parent_id' => $this->autreParent->id, 'interlocuteur_id' => $this->admin->id, 'eleve_id' => $this->sara->id]);
        Sanctum::actingAs($this->parent);
        $this->getJson("/api/conversations/{$c->id}")->assertForbidden();
        $this->actingAs($this->prof)->get("/messages/{$c->id}")->assertForbidden();
    }

    public function test_le_professeur_ecrit_seulement_aux_parents_de_ses_eleves(): void
    {
        $this->actingAs($this->prof)->post('/messages', ['destinataire' => $this->parent->id.'-'.$this->amine->id, 'contenu' => 'Amine progresse'])->assertRedirect();
        $this->assertSame(1, Conversation::count());
        $this->actingAs($this->prof)->post('/messages', ['destinataire' => $this->autreParent->id.'-'.$this->sara->id, 'contenu' => 'x'])->assertForbidden();
        // L'administration écrit à tous les parents.
        $this->actingAs($this->admin)->post('/messages', ['destinataire' => $this->autreParent->id.'-'.$this->sara->id, 'contenu' => 'Réunion'])->assertRedirect();
    }

    public function test_parent_sans_acces_a_la_messagerie_du_site(): void
    {
        $this->actingAs($this->parent)->get('/messages')->assertForbidden();
    }

    public function test_annonce_ciblee_sur_un_cycle(): void
    {
        $this->actingAs($this->admin)->post('/admin/annonces', ['titre' => 'Sortie', 'contenu' => 'Sortie au musée', 'cible' => 'cycle-'.$this->moyen->id])
            ->assertSessionHas('succes');
        $this->assertSame(1, Notification::where('type', 'annonce')->count());
        $this->assertTrue(Notification::where('utilisateur_id', $this->parent->id)->where('contenu', 'Nouvelle annonce : Sortie')->exists());

        // Le parent du moyen la voit ; le parent du primaire non.
        Sanctum::actingAs($this->parent);
        $this->getJson('/api/annonces')->assertJsonCount(1)->assertJsonPath('0.titre', 'Sortie');
        Sanctum::actingAs($this->autreParent);
        $this->getJson('/api/annonces')->assertJsonCount(0);
    }

    public function test_annonce_toute_ecole_et_suppression(): void
    {
        $this->actingAs($this->admin)->post('/admin/annonces', ['titre' => 'Vacances', 'contenu' => 'Reprise le 4 janvier', 'cible' => 'ecole']);
        $this->assertSame(2, Notification::where('type', 'annonce')->count());
        $this->assertTrue(Notification::where('utilisateur_id', $this->autreParent->id)->where('contenu', 'New announcement: Vacances')->exists());

        $annonce = Annonce::first();
        $this->actingAs($this->prof)->delete("/admin/annonces/{$annonce->id}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/admin/annonces/{$annonce->id}")->assertRedirect();
        $this->assertSame(0, Annonce::count());
    }

    public function test_tableaux_de_bord(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('4AM-2');
        $this->actingAs($this->prof)->get('/enseignant')->assertOk()->assertSee('4AM-2');
        Sanctum::actingAs($this->parent);
        $this->getJson("/api/enfants/{$this->amine->id}/resume")->assertOk()->assertJsonStructure(['moyenne_generale', 'absences_mois', 'absences_a_justifier', 'messages_non_lus']);
    }
}
