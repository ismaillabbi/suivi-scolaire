@extends('layouts.app')
@section('titre', __('app.structure'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.periodes.store') }}" class="ligne">
            @csrf
            @include('admin.periodes._champs', ['periode' => null])
            <button type="submit">{{ __('app.ajouter') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.champ.date_debut') }}</th><th>{{ __('app.champ.date_fin') }}</th><th>{{ __('app.champ.annee_scolaire') }}</th><th></th></tr>
        @forelse ($periodes as $periode)
            <tr><td>{{ $periode->nom }}</td><td>{{ $periode->date_debut->format('d-m-Y') }}</td><td>{{ $periode->date_fin->format('d-m-Y') }}</td><td>{{ $periode->annee_scolaire }}</td>
                <td>@include('partials.actions', ['modifier' => route('admin.periodes.edit', $periode), 'supprimer' => route('admin.periodes.destroy', $periode)])</td></tr>
        @empty
            <tr><td colspan="5">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
