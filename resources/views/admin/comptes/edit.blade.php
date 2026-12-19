@extends('layouts.app')
@section('titre', __('app.modifier'))

@section('contenu')
    <div class="carte">
        <form method="POST" action="{{ route('admin.comptes.update', $compte) }}" class="ligne">
            @csrf
            @method('PUT')
            @include('admin.comptes._champs')
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.comptes.index', ['role' => $compte->role]) }}">{{ __('app.annuler') }}</a>
        </form>
    </div>
@endsection
