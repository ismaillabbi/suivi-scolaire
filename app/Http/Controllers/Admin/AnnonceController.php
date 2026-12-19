<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Eleve;
use App\Services\Notificateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Annonces à sens unique : l'administration publie, les parents lisent. Pas de commentaires.
class AnnonceController extends Controller
{
    public function index(): View
    {
        return view('admin.annonces.index', [
            'annonces' => Annonce::with(['cycle', 'classe', 'auteur'])->orderByDesc('date_publication')->get(),
            'cycles' => Cycle::orderBy('id')->get(),
            'classes' => Classe::with('annee.cycle')->orderBy('nom')->get(),
        ]);
    }

    public function store(Request $request, Notificateur $notificateur): RedirectResponse
    {
        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:150'],
            'contenu' => ['required', 'string', 'max:5000'],
            // Valeur de la liste : "ecole", "cycle-3" ou "classe-7".
            'cible' => ['required', 'regex:/^(ecole|cycle-\d+|classe-\d+)$/'],
        ]);
        [$type, $id] = array_pad(explode('-', $donnees['cible']), 2, null);
        $annonce = Annonce::create([
            'titre' => $donnees['titre'],
            'contenu' => $donnees['contenu'],
            'date_publication' => now(),
            'auteur_id' => $request->user()->id,
            'cycle_id' => $type === 'cycle' ? Cycle::findOrFail($id)->id : null,
            'classe_id' => $type === 'classe' ? Classe::findOrFail($id)->id : null,
        ]);

        // Chaque parent concerné reçoit une notification (une seule, même avec deux enfants ciblés).
        $eleves = Eleve::with('parents');
        if ($annonce->classe_id) {
            $eleves->where('classe_id', $annonce->classe_id);
        } elseif ($annonce->cycle_id) {
            $eleves->whereHas('classe.annee', fn ($q) => $q->where('cycle_id', $annonce->cycle_id));
        }
        $parents = $eleves->get()->flatMap->parents->unique('id');
        foreach ($parents as $parent) {
            $notificateur->utilisateur($parent, 'annonce', 'app.notif.annonce', ['titre' => $annonce->titre], ['annonce_id' => $annonce->id]);
        }

        return back()->with('succes', __('app.annonce_publiee', ['n' => $parents->count()]));
    }

    public function destroy(Annonce $annonce): RedirectResponse
    {
        $annonce->delete();

        return back()->with('succes', __('app.supprime'));
    }
}
