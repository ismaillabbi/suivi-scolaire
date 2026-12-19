@extends('layouts.app')
@section('titre', __('app.modifier'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.annees.update', $annee) }}" class="ligne">
            @csrf
            @method('PUT')
            <div><label>{{ __('app.champ.cycle') }}</label>
                <select name="cycle_id">@foreach ($cycles as $c)<option value="{{ $c->id }}" @selected(old('cycle_id', $annee->cycle_id) == $c->id)>{{ $c->libelle() }}</option>@endforeach</select></div>
            <div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom', $annee->nom) }}" required></div>
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.annees.index') }}">{{ __('app.annuler') }}</a>
        </form>
    </div>
@endsection
