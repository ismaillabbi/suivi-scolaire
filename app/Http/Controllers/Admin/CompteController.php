<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Comptes des enseignants, des parents et des administrateurs.
// Seule l'administration crée les comptes : pas d'inscription libre.
class CompteController extends Controller
{
    public const ROLES = ['enseignant', 'parent', 'admin'];

    public function index(Request $request): View
    {
        $role = in_array($request->query('role'), self::ROLES, true) ? $request->query('role') : 'enseignant';

        return view('admin.comptes.index', [
            'role' => $role,
            'comptes' => User::where('role', $role)->withCount(['enfants', 'enseignements'])->orderBy('nom')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $this->valider($request);
        User::create($donnees);

        return redirect()->route('admin.comptes.index', ['role' => $donnees['role']])->with('succes', __('app.enregistre'));
    }

    public function edit(User $compte): View
    {
        return view('admin.comptes.edit', ['compte' => $compte]);
    }

    public function update(Request $request, User $compte): RedirectResponse
    {
        $donnees = $this->valider($request, $compte);
        // Mot de passe vide = on garde l'ancien.
        if (empty($donnees['password'])) {
            unset($donnees['password']);
        }
        // L'administrateur ne peut pas retirer son propre rôle d'admin (il perdrait l'accès).
        if ($compte->is($request->user())) {
            $donnees['role'] = 'admin';
        }
        $compte->update($donnees);

        return redirect()->route('admin.comptes.index', ['role' => $compte->role])->with('succes', __('app.enregistre'));
    }

    public function destroy(Request $request, User $compte): RedirectResponse
    {
        if ($compte->is($request->user())) {
            return back()->with('erreur', __('app.pas_soi_meme'));
        }
        try {
            $compte->delete();
        } catch (QueryException) {
            // Ex : un enseignant qui a déjà marqué des absences.
            return back()->with('erreur', __('app.suppression_impossible'));
        }

        return back()->with('succes', __('app.supprime'));
    }

    private function valider(Request $request, ?User $compte = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:50'],
            'prenom' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', Rule::unique('utilisateurs', 'email')->ignore($compte?->id)],
            'telephone' => ['nullable', 'regex:/^0[5-7][0-9]{8}$/'],
            'role' => ['required', Rule::in(self::ROLES)],
            'langue' => ['required', 'in:ar,fr,en'],
            // Obligatoire à la création, facultatif à la modification.
            'password' => [$compte ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
    }
}
