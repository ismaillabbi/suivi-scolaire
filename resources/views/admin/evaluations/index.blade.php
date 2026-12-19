@extends('layouts.app')
@section('titre', __('app.notes'))

@section('contenu')
    <form method="GET" class="ligne carte">
        <div><label>{{ __('app.champ.etat') }}</label>
            <select name="etat" onchange="this.form.submit()">
                @foreach (['a_publier', 'publiees', 'toutes'] as $e)<option value="{{ $e }}" @selected($etat === $e)>{{ __('app.etat.'.$e) }}</option>@endforeach
            </select></div>
        <div><label>{{ __('app.onglet.classes') }}</label>
            <select name="classe" onchange="this.form.submit()">
                <option value="">{{ __('app.toutes') }}</option>
                @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($classeId === $c->id)>{{ $c->nom }}</option>@endforeach
            </select></div>
    </form>
    <table>
        <tr><th>{{ __('app.onglet.classes') }}</th><th>{{ __('app.champ.matiere') }}</th><th>{{ __('app.champ.type') }}</th><th>{{ __('app.champ.date') }}</th><th>{{ __('app.champ.periode') }}</th><th class="num">{{ __('app.notes_saisies') }}</th><th>{{ __('app.champ.etat') }}</th><th></th></tr>
        @forelse ($evaluations as $e)
            <tr><td>{{ $e->classe->nom }}</td><td>{{ $e->matiere->nom }}</td><td>{{ __('app.type.'.$e->type) }}</td><td>{{ $e->date->format('d-m-Y') }}</td><td>{{ $e->periode->nom }}</td>
                <td class="num">{{ $e->notes_count }}</td>
                <td><span class="badge {{ $e->publiee ? 'vert' : 'orange' }}">{{ $e->publiee ? __('app.publiee') : __('app.non_publiee') }}</span></td>
                <td><a href="{{ route('admin.evaluations.show', $e) }}">{{ __('app.relire') }}</a></td></tr>
        @empty
            <tr><td colspan="8">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
