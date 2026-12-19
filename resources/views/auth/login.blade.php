@extends('layouts.app')
@section('titre', __('app.connexion'))

@section('contenu')
    <div class="carte" style="max-width: 420px; margin: 40px auto;">
        <h2 style="margin-top: 0">{{ __('app.nom_app') }}</h2>
        <p style="color: #6c7580">{{ __('app.sous_titre') }}</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <p>
                <label for="email">{{ __('app.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr" style="width: 100%">
            </p>
            <p>
                <label for="password">{{ __('app.mot_de_passe') }}</label>
                <input id="password" type="password" name="password" required dir="ltr" style="width: 100%">
            </p>
            <button type="submit" style="width: 100%">{{ __('app.connexion') }}</button>
        </form>
        <p style="color: #6c7580; font-size: 14px">{{ __('app.parents_mobile') }}</p>
    </div>
@endsection
