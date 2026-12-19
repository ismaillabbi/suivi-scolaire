@extends('layouts.app')
@section('titre', __('app.modifier'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.matieres.update', $matiere) }}" class="ligne">
            @csrf
            @method('PUT')
            <div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom', $matiere->nom) }}" required></div>
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.matieres.index') }}">{{ __('app.annuler') }}</a>
        </form>
    </div>
@endsection
