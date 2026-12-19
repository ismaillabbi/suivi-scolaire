<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $identifiants = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Auth::attempt compare le mot de passe avec sa version hachée en base.
        if (! Auth::attempt($identifiants)) {
            return back()->withErrors(['email' => __('app.identifiants_incorrects')])->onlyInput('email');
        }

        // Les parents utilisent l'application mobile, pas l'espace web.
        if ($request->user()->role === 'parent') {
            Auth::logout();

            return back()->withErrors(['email' => __('app.parent_application')])->onlyInput('email');
        }

        // Nouvelle session après connexion (protection contre la fixation de session).
        $request->session()->regenerate();
        $request->session()->put('langue', $request->user()->langue);

        return redirect()->intended(self::accueil($request->user()->role));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public static function accueil(string $role): string
    {
        return $role === 'admin' ? route('admin.tableau') : route('enseignant.accueil');
    }
}
