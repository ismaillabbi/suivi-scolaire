@extends('layouts.app')
@section('titre', __('app.modifier'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.cycles.update', $cycle) }}" class="ligne">
            @csrf
            @method('PUT')
            <div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom', $cycle->nom) }}" required></div>
            <div><label>{{ __('app.champ.note_max') }}</label>
                <select name="note_max">
                    @foreach ([10, 20] as $v)<option value="{{ $v }}" @selected(old('note_max', $cycle->note_max) == $v)>{{ $v }}</option>@endforeach
                </select></div>
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.cycles.index') }}">{{ __('app.annuler') }}</a>
        </form>
    </div>
@endsection
