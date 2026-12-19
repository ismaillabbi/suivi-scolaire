<!DOCTYPE html>
{{-- dir="rtl" pour l'arabe, dir="ltr" pour le français et l'anglais --}}
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') · {{ __('app.nom_app') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Tahoma, Arial, sans-serif; background: #f4f6fa; color: #212529; margin: 0; }
        a { color: #1f5fae; }
        .page { display: flex; min-height: 100vh; }
        /* La barre latérale est au début de la ligne : à droite en arabe, à gauche sinon. */
        .menu { width: 240px; background: #16325c; color: #fff; padding: 20px 12px; }
        .menu h2 { margin: 0 8px 4px; font-size: 20px; }
        .menu small { margin: 0 8px; color: #aabdd8; display: block; margin-bottom: 18px; }
        .menu a { display: block; color: #cdd7e8; text-decoration: none; padding: 10px 12px; border-radius: 8px; margin-bottom: 4px; }
        .menu a.actif, .menu a:hover { background: #1f5fae; color: #fff; }
        .contenu { flex: 1; }
        .entete { background: #fff; border-bottom: 1px solid #dee2e8; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .entete h1 { font-size: 22px; margin: 0; }
        .langues a { margin-inline-start: 8px; text-decoration: none; }
        .langues a.actif { font-weight: bold; text-decoration: underline; }
        main { padding: 24px 28px; }
        .carte { background: #fff; border: 1px solid #dee2e8; border-radius: 10px; padding: 18px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border-bottom: 1px solid #e6e9ee; text-align: start; }
        th { background: #eef2f8; color: #5a6472; font-size: 14px; }
        form.ligne { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
        label { display: block; font-size: 13px; color: #6c7580; margin-bottom: 4px; }
        input, select { padding: 8px 10px; border: 1px solid #c8ced6; border-radius: 6px; font: inherit; min-width: 160px; }
        button, .bouton { background: #1f5fae; color: #fff; border: 0; border-radius: 6px; padding: 9px 16px; font: inherit; cursor: pointer; text-decoration: none; display: inline-block; }
        button.danger { background: none; color: #c43030; padding: 0; }
        .actions { display: flex; gap: 14px; align-items: center; }
        .message { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
        .succes { background: #e3f4ea; color: #22764e; }
        .erreur { background: #fbe7e7; color: #a42828; }
        .onglets { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
        .onglets a { padding: 8px 14px; border: 1px solid #dee2e8; border-radius: 8px; background: #fff; text-decoration: none; color: #212529; }
        .onglets a.actif { background: #1f5fae; color: #fff; border-color: #1f5fae; }
        .chiffres { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; }
        td.num, th.num { text-align: center; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 12px; font-size: 13px; font-weight: bold; }
        .badge.vert { background: #e3f4ea; color: #22764e; } .badge.orange { background: #fdf0de; color: #b4650f; } .badge.rouge { background: #fbe7e7; color: #a42828; } .badge.gris { background: #eceff3; color: #5a6472; }
        .chiffres .carte strong { display: block; font-size: 34px; color: #1f5fae; }
    </style>
</head>
<body>
<div class="page">
    @auth
        <nav class="menu">
            <h2>{{ __('app.nom_app') }}</h2>
            <small>{{ auth()->user()->prenom }} {{ auth()->user()->nom }}</small>
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('admin.tableau') }}" class="{{ request()->routeIs('admin.tableau') ? 'actif' : '' }}">{{ __('app.tableau_de_bord') }}</a>
                <a href="{{ route('admin.cycles.index') }}" class="{{ request()->routeIs('admin.cycles.*', 'admin.annees.*', 'admin.classes.*', 'admin.matieres.*', 'admin.programme.*', 'admin.periodes.*') ? 'actif' : '' }}">{{ __('app.structure') }}</a>
                <a href="{{ route('admin.comptes.index') }}" class="{{ request()->routeIs('admin.comptes.*') ? 'actif' : '' }}">{{ __('app.comptes') }}</a>
                <a href="{{ route('admin.eleves.index') }}" class="{{ request()->routeIs('admin.eleves.*') ? 'actif' : '' }}">{{ __('app.eleves_parents') }}</a>
                <a href="{{ route('admin.enseignements.index') }}" class="{{ request()->routeIs('admin.enseignements.*') ? 'actif' : '' }}">{{ __('app.affectations') }}</a>
                <a href="{{ route('admin.evaluations.index') }}" class="{{ request()->routeIs('admin.evaluations.*') ? 'actif' : '' }}">{{ __('app.notes') }}</a>
                <a href="{{ route('admin.releve') }}" class="{{ request()->routeIs('admin.releve') ? 'actif' : '' }}">{{ __('app.releve') }}</a>
                <a href="{{ route('admin.absences.index') }}" class="{{ request()->routeIs('admin.absences.*') ? 'actif' : '' }}">{{ __('app.justifications') }}</a>
                <a href="{{ route('admin.annonces.index') }}" class="{{ request()->routeIs('admin.annonces.*') ? 'actif' : '' }}">{{ __('app.annonces') }}</a>
            @else
                <a href="{{ route('enseignant.accueil') }}" class="{{ request()->routeIs('enseignant.accueil') ? 'actif' : '' }}">{{ __('app.mes_classes') }}</a>
                <a href="{{ route('enseignant.notes.index') }}" class="{{ request()->routeIs('enseignant.notes.*') ? 'actif' : '' }}">{{ __('app.saisie_notes') }}</a>
                <a href="{{ route('enseignant.absences.index') }}" class="{{ request()->routeIs('enseignant.absences.*') ? 'actif' : '' }}">{{ __('app.absences') }}</a>
            @endif
            {{-- Messagerie commune à l'administration et aux enseignants, avec le nombre de messages non lus. --}}
            @php($nonLus = \App\Models\Message::nonLusPour(auth()->user()))
            <a href="{{ route('messages.index') }}" class="{{ request()->routeIs('messages.*') ? 'actif' : '' }}">{{ __('app.messages') }} @if ($nonLus)<span class="badge orange">{{ $nonLus }}</span>@endif</a>
            <form method="POST" action="{{ route('logout') }}" style="margin-top: 24px">
                @csrf
                <button type="submit">{{ __('app.deconnexion') }}</button>
            </form>
        </nav>
    @endauth
    <div class="contenu">
        <div class="entete">
            <h1>@yield('titre')</h1>
            <span class="langues">
                {{ __('app.langue') }} :
                <a href="{{ route('langue', 'ar') }}" class="{{ app()->getLocale() === 'ar' ? 'actif' : '' }}">العربية</a>
                <a href="{{ route('langue', 'fr') }}" class="{{ app()->getLocale() === 'fr' ? 'actif' : '' }}">Français</a>
                <a href="{{ route('langue', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'actif' : '' }}">English</a>
            </span>
        </div>
        <main>
            @if (session('succes'))<div class="message succes">{{ session('succes') }}</div>@endif
            @if (session('erreur'))<div class="message erreur">{{ session('erreur') }}</div>@endif
            @if ($errors->any())
                <div class="message erreur">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            @yield('contenu')
        </main>
    </div>
</div>
</body>
</html>
