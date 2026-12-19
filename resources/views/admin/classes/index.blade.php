@extends('layouts.app')
@section('titre', __('app.structure'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.classes.store') }}" class="ligne">
            @csrf
            @include('admin.classes._champs', ['classe' => null])
            <button type="submit">{{ __('app.ajouter') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.annee') }}</th><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.champ.filiere') }}</th><th>{{ __('app.champ.annee_scolaire') }}</th><th>{{ __('app.chiffre.eleves') }}</th><th></th></tr>
        @forelse ($classes as $classe)
            <tr><td>{{ $classe->annee->cycle->libelle() }} · {{ $classe->annee->nom }}</td><td>{{ $classe->nom }}</td><td>{{ $classe->filiere }}</td><td>{{ $classe->annee_scolaire }}</td><td>{{ $classe->eleves_count }}</td>
                <td>@include('partials.actions', ['modifier' => route('admin.classes.edit', $classe), 'supprimer' => route('admin.classes.destroy', $classe)])</td></tr>
        @empty
            <tr><td colspan="6">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
