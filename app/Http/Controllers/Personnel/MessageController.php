<?php

namespace App\Http\Controllers\Personnel;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Eleve;
use App\Models\User;
use App\Services\Messagerie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

// Messagerie côté école (administration et enseignants), sur le site.
// Une conversation relie toujours un parent, un membre de l'école et un élève.
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $moi = $request->user();
        $conversations = $moi->conversationsPersonnel()->with(['parent', 'eleve.classe'])->latest('updated_at')->get();

        return view('messages.index', [
            'conversations' => $conversations,
            'nonLus' => $conversations->mapWithKeys(fn ($c) => [$c->id => $c->nonLusPour($moi)]),
            'destinataires' => $this->destinataires($moi),
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        abort_unless($conversation->participe($request->user()), 403);
        // Ouvrir la conversation marque comme lus les messages du parent.
        $conversation->messages()->where('expediteur_id', '!=', $request->user()->id)->update(['lu' => true]);

        return view('messages.show', ['conversation' => $conversation->load(['parent', 'eleve.classe', 'messages'])]);
    }

    // Le membre de l'école ouvre une conversation avec un parent, à propos d'un de ses enfants.
    public function store(Request $request, Messagerie $messagerie): RedirectResponse
    {
        $donnees = $request->validate([
            'destinataire' => ['required', 'regex:/^\d+-\d+$/'], // "parent_id-eleve_id"
            'contenu' => ['required', 'string', 'max:2000'],
        ]);
        [$parentId, $eleveId] = array_map('intval', explode('-', $donnees['destinataire']));
        $paire = $this->destinataires($request->user())->first(fn ($d) => $d['parent']->id === $parentId && $d['eleve']->id === $eleveId);
        abort_unless($paire, 403); // un enseignant n'écrit qu'aux parents de ses élèves

        $conversation = Conversation::firstOrCreate(['parent_id' => $parentId, 'interlocuteur_id' => $request->user()->id, 'eleve_id' => $eleveId]);
        $messagerie->envoyer($conversation, $request->user(), $donnees['contenu']);

        return redirect()->route('messages.show', $conversation);
    }

    public function repondre(Request $request, Conversation $conversation, Messagerie $messagerie): RedirectResponse
    {
        abort_unless($conversation->participe($request->user()), 403);
        $donnees = $request->validate(['contenu' => ['required', 'string', 'max:2000']]);
        $messagerie->envoyer($conversation, $request->user(), $donnees['contenu']);

        return redirect()->route('messages.show', $conversation);
    }

    /**
     * Couples (parent, élève) auxquels cet utilisateur peut écrire :
     * l'administration écrit à tous les parents, l'enseignant aux parents des élèves de ses classes.
     */
    private function destinataires(User $moi): Collection
    {
        $eleves = Eleve::with(['parents', 'classe'])->orderBy('nom')->orderBy('prenom');
        if ($moi->role === 'enseignant') {
            $eleves->whereIn('classe_id', $moi->enseignements()->pluck('classe_id'));
        }

        return $eleves->get()->flatMap(fn ($e) => $e->parents->map(fn ($p) => ['parent' => $p, 'eleve' => $e]));
    }
}
