<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Eleve;
use App\Models\Enseignement;
use App\Models\User;
use App\Services\Messagerie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// Messagerie côté parent (maquette m5).
class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $parent = $request->user();

        return response()->json($parent->conversationsParent()->with(['interlocuteur', 'eleve'])->latest('updated_at')->get()->map(fn ($c) => [
            'id' => $c->id,
            'interlocuteur' => $c->interlocuteur->nomComplet(),
            'eleve' => $c->eleve->prenom,
            'dernier_message' => $c->messages()->reorder()->latest('id')->value('contenu'),
            'non_lus' => $c->nonLusPour($parent),
        ]));
    }

    // Nouvelle conversation (ou reprise de l'existante) avec le premier message.
    public function store(Request $request, Messagerie $messagerie): JsonResponse
    {
        $donnees = $request->validate([
            'eleve_id' => ['required', 'exists:eleves,id'],
            'interlocuteur_id' => ['required', 'exists:utilisateurs,id'],
            'contenu' => ['required', 'string', 'max:2000'],
        ]);
        $parent = $request->user();
        $eleve = Eleve::findOrFail($donnees['eleve_id']);
        abort_unless($parent->estParentDe($eleve), 403);

        // On ne peut écrire qu'à l'administration ou à un enseignant de la classe de l'enfant.
        $interlocuteur = User::findOrFail($donnees['interlocuteur_id']);
        $autorise = $interlocuteur->role === 'admin'
            || Enseignement::where(['enseignant_id' => $interlocuteur->id, 'classe_id' => $eleve->classe_id])->exists();
        if (! $autorise) {
            throw ValidationException::withMessages(['interlocuteur_id' => __('app.interlocuteur_interdit')]);
        }

        $conversation = Conversation::firstOrCreate(['parent_id' => $parent->id, 'interlocuteur_id' => $interlocuteur->id, 'eleve_id' => $eleve->id]);
        $messagerie->envoyer($conversation, $parent, $donnees['contenu']);

        return response()->json(['id' => $conversation->id], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->participe($request->user()), 403);
        // Ouvrir la conversation marque comme lus les messages reçus.
        $conversation->messages()->where('expediteur_id', '!=', $request->user()->id)->update(['lu' => true]);

        return response()->json([
            'id' => $conversation->id,
            'interlocuteur' => $conversation->interlocuteur->nomComplet(),
            'eleve' => $conversation->eleve->prenom,
            'messages' => $conversation->messages()->get()->map(fn ($m) => [
                'id' => $m->id, 'contenu' => $m->contenu, 'date' => $m->date_envoi->toIso8601String(), 'moi' => $m->expediteur_id === $request->user()->id,
            ]),
        ]);
    }

    public function repondre(Request $request, Conversation $conversation, Messagerie $messagerie): JsonResponse
    {
        abort_unless($conversation->participe($request->user()), 403);
        $donnees = $request->validate(['contenu' => ['required', 'string', 'max:2000']]);
        $message = $messagerie->envoyer($conversation, $request->user(), $donnees['contenu']);

        return response()->json(['id' => $message->id], 201);
    }
}
