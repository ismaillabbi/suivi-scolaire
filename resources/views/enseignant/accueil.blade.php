@extends('layouts.app')
@section('titre', __('app.mes_classes'))

@section('contenu')
    <div class="carte">{{ __('app.bienvenue') }}, {{ auth()->user()->prenom }}. {{ __('app.bientot') }}</div>
    <table>
        <tr><th>{{ __('app.onglet.classes') }}</th><th>{{ __('app.champ.matiere') }}</th></tr>
        @forelse ($affectations as $a)
            <tr><td>{{ $a->classe->annee->cycle->libelle() }} · {{ $a->classe->nom }}</td><td>{{ $a->matiere->nom }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('app.aucune_affectation') }}</td></tr>
        @endforelse
    </table>
@endsection
