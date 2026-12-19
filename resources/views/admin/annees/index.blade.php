@extends('layouts.app')
@section('titre', __('app.structure'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.annees.store') }}" class="ligne">
            @csrf
            <div><label>{{ __('app.champ.cycle') }}</label>
                <select name="cycle_id">@foreach ($cycles as $c)<option value="{{ $c->id }}" @selected(old('cycle_id') == $c->id)>{{ $c->libelle() }}</option>@endforeach</select></div>
            <div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom') }}" required placeholder="4AM"></div>
            <button type="submit">{{ __('app.ajouter') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.cycle') }}</th><th>{{ __('app.champ.nom') }}</th><th></th></tr>
        @forelse ($annees as $annee)
            <tr><td>{{ $annee->cycle->libelle() }}</td><td>{{ $annee->nom }}</td>
                <td>@include('partials.actions', ['modifier' => route('admin.annees.edit', $annee), 'supprimer' => route('admin.annees.destroy', $annee)])</td></tr>
        @empty
            <tr><td colspan="3">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
