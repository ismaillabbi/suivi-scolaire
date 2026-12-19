@extends('layouts.app')
@section('titre', __('app.mes_classes'))

@section('contenu')
    <div class="carte">{{ __('app.bienvenue') }}, {{ auth()->user()->prenom }}.</div>
    <div class="chiffres">
        @foreach ($chiffres as $cle => $valeur)
            <div class="carte"><span>{{ __('app.chiffre.'.$cle) }}</span><strong>{{ $valeur }}</strong></div>
        @endforeach
    </div>
    <table>
        <tr><th>{{ __('app.onglet.classes') }}</th><th>{{ __('app.champ.matiere') }}</th></tr>
        @forelse ($affectations as $a)
            <tr><td>{{ $a->classe->annee->cycle->libelle() }} · {{ $a->classe->nom }}</td><td>{{ $a->matiere->nom }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('app.aucune_affectation') }}</td></tr>
        @endforelse
    </table>
@endsection
