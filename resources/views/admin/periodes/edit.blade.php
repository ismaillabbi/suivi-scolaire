@extends('layouts.app')
@section('titre', __('app.modifier'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.periodes.update', $periode) }}" class="ligne">
            @csrf
            @method('PUT')
            @include('admin.periodes._champs')
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.periodes.index') }}">{{ __('app.annuler') }}</a>
        </form>
    </div>
@endsection
