@extends('layouts.app')
@section('titre', __('app.mes_classes'))

@section('contenu')
    <div class="carte">{{ __('app.bienvenue') }}, {{ auth()->user()->prenom }}. {{ __('app.bientot') }}</div>
@endsection
