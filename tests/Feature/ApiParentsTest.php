<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Annee;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Étape 6 : l'API de l'application des parents.
class ApiParentsTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private User $autreParent;

    private Eleve $amine;

    private Eleve $yacine;

    private Matiere $maths;

    private Classe $classe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parent = User::factory()->create(['role' => 'parent', 'email' => 'parent@ecole.dz', 'langue' => 'fr']);
        $this->autreParent = User::factory()->create(['role' => 'parent']);
        $annee = Annee::create(['nom' => '4AM', 'cycle_id' => Cycle::create(['nom' => 'moyen', 'note_max' => 20])->id]);
        $this->classe = Classe::create(['nom' => '4AM-2', 'annee_id' => $annee->id, 'annee_scolaire' => '2026/2027']);
        $this->maths = Matiere::create(['nom' => 'Maths']);
        $annee->matieres()->attach($this->maths->id, ['coefficient' => 4]);
        $this->amine = Eleve::create(['nom' => 'Mansouri', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);
        $this->yacine = Eleve::create(['nom' => 'Hamdi', 'prenom' => 'Yacine', 'date_naissance' => '2012-06-25', 'classe_id' => $this->classe->id]);
        $this->amine->parents()->attach($this->parent->id, ['lien' => 'pere']);
        $this->yacine->parents()->attach($this->autreParent->id, ['lien' => 'mere']);
    }

    private function prof(): User
    {
        return User::firstWhere('role', 'enseignant') ?? User::factory()->create(['role' => 'enseignant']);
    }

    public function test_un_parent_obtient_un_jeton(): void
    {
        $this->postJson('/api/connexion', ['email' => 'parent@ecole.dz', 'password' => 'password'])
            ->assertOk()->assertJsonStructure(['jeton', 'utilisateur' => ['id', 'langue']]);
    }

    public function test_mauvais_mot_de_passe_et_personnel_refuses(): void
    {
        $this->postJson('/api/connexion', ['email' => 'parent@ecole.dz', 'password' => 'faux'])->assertStatus(422);
        $prof = User::factory()->create(['role' => 'enseignant']);
        $this->postJson('/api/connexion', ['email' => $prof->email, 'password' => 'password'])->assertStatus(422);
    }

    public function test_sans_jeton_acces_refuse(): void
    {
        $this->getJson('/api/enfants')->assertUnauthorized();
    }

    public function test_un_jeton_de_professeur_ne_sert_pas_dans_l_api(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'enseignant']));
        $this->getJson('/api/enfants')->assertForbidden();
    }

    public function test_le_parent_voit_seulement_ses_enfants(): void
    {
        Sanctum::actingAs($this->parent);
        $this->getJson('/api/enfants')->assertOk()->assertJsonCount(1)->assertJsonPath('0.prenom', 'Amine');
        // L'enfant d'un autre parent est interdit, sur toutes les routes.
        foreach (['resume', 'notes', 'absences', 'interlocuteurs'] as $route) {
            $this->getJson("/api/enfants/{$this->yacine->id}/$route")->assertForbidden();
        }
    }

    public function test_notes_publiees_seulement_avec_moyennes(): void
    {
        $periode = Periode::create(['nom' => 'T1', 'date_debut' => today()->subMonth(), 'date_fin' => today()->addMonth(), 'annee_scolaire' => '2026/2027']);
        $ev = fn ($type, $publiee) => Evaluation::create(['type' => $type, 'date' => today(), 'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id, 'periode_id' => $periode->id, 'publiee' => $publiee]);
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $ev('devoir', true)->id, 'valeur' => 12]);
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $ev('examen', true)->id, 'valeur' => 15]);
        Note::create(['eleve_id' => $this->amine->id, 'evaluation_id' => $ev('examen', false)->id, 'valeur' => 2]); // non publiée

        Sanctum::actingAs($this->parent);
        $r = $this->getJson("/api/enfants/{$this->amine->id}/notes")->assertOk();
        // (12×1 + 15×2) / 3 = 14
        $r->assertJsonPath('moyenne_generale', 14)->assertJsonPath('matieres.0.moyenne', 14);
        $this->assertCount(2, $r->json('matieres.0.notes'));
    }

    public function test_justifier_une_absence_avec_photo(): void
    {
        Storage::fake('local');
        $absence = Absence::create(['eleve_id' => $this->amine->id, 'date' => today(), 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'matiere_id' => $this->maths->id, 'enseignant_id' => $this->prof()->id, 'statut' => 'non_justifiee']);

        Sanctum::actingAs($this->parent);
        $this->postJson("/api/absences/{$absence->id}/justification", ['motif' => 'Malade', 'justificatif' => UploadedFile::fake()->image('certificat.jpg')])
            ->assertOk()->assertJsonPath('statut', 'en_attente');
        $absence->refresh();
        $this->assertSame('en_attente', $absence->statut);
        Storage::disk('local')->assertExists($absence->justificatif);

        // Deuxième envoi refusé : la demande est déjà en cours.
        $this->postJson("/api/absences/{$absence->id}/justification", ['motif' => 'Encore'])->assertStatus(422);
    }

    public function test_pas_de_justification_pour_l_enfant_d_un_autre(): void
    {
        $absence = Absence::create(['eleve_id' => $this->yacine->id, 'date' => today(), 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'matiere_id' => $this->maths->id, 'enseignant_id' => $this->prof()->id, 'statut' => 'non_justifiee']);
        Sanctum::actingAs($this->parent);
        $this->postJson("/api/absences/{$absence->id}/justification", ['motif' => 'x'])->assertForbidden();
    }

    public function test_changer_de_langue_change_la_langue_des_reponses(): void
    {
        Sanctum::actingAs($this->parent);
        $this->putJson('/api/moi', ['langue' => 'ar', 'token_fcm' => 'abc'])->assertOk()->assertJsonPath('langue', 'ar');
        $this->assertSame('abc', $this->parent->fresh()->token_fcm);
        Absence::create(['eleve_id' => $this->amine->id, 'date' => today(), 'heure_debut' => '08:00', 'heure_fin' => '09:00', 'matiere_id' => $this->maths->id, 'enseignant_id' => $this->prof()->id, 'statut' => 'non_justifiee']);
        $this->getJson("/api/enfants/{$this->amine->id}/absences")->assertJsonPath('0.statut_libelle', 'غير مبرر');
        $this->putJson('/api/moi', ['langue' => 'de'])->assertStatus(422);
    }

    public function test_deconnexion_supprime_le_jeton(): void
    {
        $jeton = $this->postJson('/api/connexion', ['email' => 'parent@ecole.dz', 'password' => 'password'])->json('jeton');
        $this->withToken($jeton)->postJson('/api/deconnexion')->assertOk();
        $this->assertSame(0, $this->parent->tokens()->count());
    }

    public function test_interlocuteurs_admin_et_professeurs_de_la_classe(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $prof = User::factory()->create(['role' => 'enseignant']);
        User::factory()->create(['role' => 'enseignant']); // pas dans la classe
        Enseignement::create(['enseignant_id' => $prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id]);

        Sanctum::actingAs($this->parent);
        $ids = collect($this->getJson("/api/enfants/{$this->amine->id}/interlocuteurs")->json())->pluck('id')->sort()->values()->all();
        $this->assertSame([$admin->id, $prof->id], $ids);
    }
}
