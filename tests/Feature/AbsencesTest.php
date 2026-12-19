<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Annee;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\Matiere;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsencesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $prof;

    private User $pere;

    private User $mere;

    private Classe $classe;

    private Matiere $maths;

    private Eleve $amine;

    private Eleve $yacine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->prof = User::factory()->create(['role' => 'enseignant']);
        $this->pere = User::factory()->create(['role' => 'parent', 'langue' => 'ar']);
        $this->mere = User::factory()->create(['role' => 'parent', 'langue' => 'en']);
        $annee = Annee::create(['nom' => '4AM', 'cycle_id' => Cycle::create(['nom' => 'moyen', 'note_max' => 20])->id]);
        $this->classe = Classe::create(['nom' => '4AM-2', 'annee_id' => $annee->id, 'annee_scolaire' => '2026/2027']);
        $this->maths = Matiere::create(['nom' => 'Maths']);
        $annee->matieres()->attach($this->maths->id, ['coefficient' => 4]);
        Enseignement::create(['enseignant_id' => $this->prof->id, 'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id]);
        $this->amine = Eleve::create(['nom' => 'Mansouri', 'prenom' => 'Amine', 'date_naissance' => '2012-03-14', 'classe_id' => $this->classe->id]);
        $this->yacine = Eleve::create(['nom' => 'Hamdi', 'prenom' => 'Yacine', 'date_naissance' => '2012-06-25', 'classe_id' => $this->classe->id]);
        $this->amine->parents()->attach([$this->pere->id => ['lien' => 'pere'], $this->mere->id => ['lien' => 'mere']]);
    }

    private function appel(array $absents, array $plus = [])
    {
        return $this->actingAs($this->prof)->post('/enseignant/absences', array_merge([
            'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id, 'date' => today()->format('Y-m-d'),
            'heure_debut' => '08:00', 'heure_fin' => '09:00', 'absents' => $absents,
        ], $plus));
    }

    public function test_l_appel_cree_l_absence_et_previent_chaque_parent_dans_sa_langue(): void
    {
        $this->appel([$this->amine->id])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('absences', ['eleve_id' => $this->amine->id, 'statut' => 'non_justifiee', 'enseignant_id' => $this->prof->id]);
        $this->assertDatabaseMissing('absences', ['eleve_id' => $this->yacine->id]);
        $this->assertSame(2, Notification::where('type', 'absence')->count());
        $this->assertStringContainsString('غياب Amine', Notification::where('utilisateur_id', $this->pere->id)->value('contenu'));
        $this->assertStringContainsString('Amine was absent', Notification::where('utilisateur_id', $this->mere->id)->value('contenu'));
    }

    public function test_valider_deux_fois_ne_cree_pas_de_doublon_et_decocher_corrige(): void
    {
        $this->appel([$this->amine->id]);
        $this->appel([$this->amine->id]);
        $this->assertSame(1, Absence::count());
        $this->assertSame(2, Notification::count());

        $this->appel([]); // l'enseignant s'est trompé : il décoche
        $this->assertSame(0, Absence::count());
    }

    public function test_une_absence_en_cours_de_justification_n_est_pas_supprimee(): void
    {
        $this->appel([$this->amine->id]);
        Absence::first()->update(['statut' => 'en_attente', 'motif' => 'Malade']);

        $this->appel([]);
        $this->assertSame(1, Absence::count());
    }

    public function test_pas_d_appel_dans_le_futur_ni_dans_une_classe_non_affectee(): void
    {
        $this->appel([$this->amine->id], ['date' => today()->addDay()->format('Y-m-d')])->assertSessionHasErrors('date');
        $this->appel([$this->amine->id], ['heure_fin' => '07:00'])->assertSessionHasErrors('heure_fin');

        $autre = User::factory()->create(['role' => 'enseignant']);
        $this->actingAs($autre)->post('/enseignant/absences', [
            'classe_id' => $this->classe->id, 'matiere_id' => $this->maths->id, 'date' => today()->format('Y-m-d'),
            'heure_debut' => '08:00', 'heure_fin' => '09:00', 'absents' => [$this->amine->id],
        ])->assertForbidden();
    }

    public function test_l_admin_accepte_ou_refuse_une_justification_et_le_parent_est_prevenu(): void
    {
        $this->appel([$this->amine->id]);
        $absence = Absence::first();
        $absence->update(['statut' => 'en_attente', 'motif' => 'Malade']);
        Notification::query()->delete();

        $this->actingAs($this->admin)->post("/admin/absences/{$absence->id}/valider");
        $this->assertSame('justifiee', $absence->fresh()->statut);
        $this->assertSame(2, Notification::count());
        $this->assertStringContainsString('Justification accepted', Notification::where('utilisateur_id', $this->mere->id)->value('contenu'));

        // Déjà traitée : on ne peut plus la refuser.
        $this->actingAs($this->admin)->post("/admin/absences/{$absence->id}/refuser")->assertSessionHas('erreur');
        $this->assertSame('justifiee', $absence->fresh()->statut);
    }

    public function test_une_absence_non_justifiee_ne_peut_pas_etre_acceptee(): void
    {
        $this->appel([$this->amine->id]);

        $this->actingAs($this->admin)->post('/admin/absences/'.Absence::first()->id.'/valider')->assertSessionHas('erreur');
        $this->assertSame('non_justifiee', Absence::first()->statut);
    }

    public function test_le_justificatif_est_prive(): void
    {
        Storage::fake('local');
        $this->appel([$this->amine->id]);
        $chemin = UploadedFile::fake()->image('certificat.jpg')->store('justificatifs', 'local');
        $absence = Absence::first();
        $absence->update(['statut' => 'en_attente', 'justificatif' => $chemin]);

        $this->actingAs($this->admin)->get("/admin/absences/{$absence->id}/justificatif")->assertOk();
        $this->actingAs($this->prof)->get("/admin/absences/{$absence->id}/justificatif")->assertForbidden();
    }

    public function test_les_pages_des_absences_s_affichent_dans_les_trois_langues(): void
    {
        $this->appel([$this->amine->id]);
        foreach (['ar', 'fr', 'en'] as $langue) {
            $this->prof->update(['langue' => $langue]);
            $this->admin->update(['langue' => $langue]);
            $this->actingAs($this->prof)->get('/enseignant/absences')->assertOk()->assertSee('Amine');
            foreach (['en_attente', 'non_justifiee', 'justifiee', 'refusee'] as $s) {
                $this->actingAs($this->admin)->get('/admin/absences?statut='.$s)->assertOk();
            }
        }
    }
}
