@extends('layouts.app')

@section('contenu')
    <h1>{{ __('app.bienvenue') }}</h1>
    <p>{{ __('app.sous_titre') }}</p>
    <ul>
        <li>{{ __('app.tableau_de_bord') }}</li>
        <li>{{ __('app.structure') }}</li>
        <li>{{ __('app.saisie_notes') }}</li>
        <li>{{ __('app.absences') }}</li>
        <li>{{ __('app.messages') }}</li>
    </ul>
@endsection
