@extends('layouts.app')
@section('titre', __('app.structure'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.matieres.store') }}" class="ligne">
            @csrf
            <div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom') }}" required></div>
            <button type="submit">{{ __('app.ajouter') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th></th></tr>
        @forelse ($matieres as $matiere)
            <tr><td>{{ $matiere->nom }}</td>
                <td>@include('partials.actions', ['modifier' => route('admin.matieres.edit', $matiere), 'supprimer' => route('admin.matieres.destroy', $matiere)])</td></tr>
        @empty
            <tr><td colspan="2">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
