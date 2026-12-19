@extends('layouts.app')
@section('titre', __('app.modifier'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.classes.update', $classe) }}" class="ligne">
            @csrf
            @method('PUT')
            @include('admin.classes._champs')
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.classes.index') }}">{{ __('app.annuler') }}</a>
        </form>
    </div>
@endsection
