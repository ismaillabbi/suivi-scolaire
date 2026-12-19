@extends('layouts.app')
@section('titre', __('app.tableau_de_bord'))

@section('contenu')
    <div class="chiffres">
        @foreach ($chiffres as $cle => $valeur)
            <div class="carte"><span>{{ __('app.chiffre.'.$cle) }}</span><strong>{{ $valeur }}</strong></div>
        @endforeach
    </div>
@endsection
