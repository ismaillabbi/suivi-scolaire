@extends('layouts.app')
@section('titre', __('app.saisie_notes'))

@section('contenu')
    @if ($affectations->isEmpty() || ! $periode)
        <div class="carte">{{ $affectations->isEmpty() ? __('app.aucune_affectation') : __('app.aucune_periode') }}</div>
    @else
        <form method="GET" class="ligne carte">
            <div><label>{{ __('app.onglet.classes') }} · {{ __('app.champ.matiere') }}</label>
                <select onchange="var v=this.value.split('-'); this.form.classe.value=v[0]; this.form.matiere.value=v[1]; this.form.submit()">
                    @foreach ($affectations as $a)
                        <option value="{{ $a->classe_id }}-{{ $a->matiere_id }}" @selected($a->is($choix))>{{ $a->classe->nom }} · {{ $a->matiere->nom }}</option>
                    @endforeach
                </select></div>
            <input type="hidden" name="classe" value="{{ $choix->classe_id }}"><input type="hidden" name="matiere" value="{{ $choix->matiere_id }}">
            <div><label>{{ __('app.champ.periode') }}</label>
                <select name="periode" onchange="this.form.submit()">@foreach ($periodes as $p)<option value="{{ $p->id }}" @selected($p->is($periode))>{{ $p->nom }}</option>@endforeach</select></div>
        </form>

        <table>
            <tr><th>{{ __('app.champ.type') }}</th><th>{{ __('app.champ.date') }}</th><th class="num">{{ __('app.notes_saisies') }}</th><th>{{ __('app.champ.etat') }}</th><th></th></tr>
            @forelse ($evaluations as $e)
                <tr><td>{{ __('app.type.'.$e->type) }}</td><td>{{ $e->date->format('d-m-Y') }}</td><td class="num">{{ $e->notes_count }}</td>
                    <td><span class="badge {{ $e->publiee ? 'vert' : 'orange' }}">{{ $e->publiee ? __('app.publiee') : __('app.non_publiee') }}</span></td>
                    <td><a href="{{ route('enseignant.notes.saisie', $e) }}">{{ $e->publiee ? __('app.voir') : __('app.saisir') }}</a></td></tr>
            @empty
                <tr><td colspan="5">{{ __('app.aucun') }}</td></tr>
            @endforelse
        </table>

        <div class="carte" style="margin-top: 16px">
            <h3 style="margin-top: 0">{{ __('app.nouvelle_evaluation') }}</h3>
            <form method="POST" action="{{ route('enseignant.evaluations.store') }}" class="ligne">
                @csrf
                <input type="hidden" name="classe_id" value="{{ $choix->classe_id }}">
                <input type="hidden" name="matiere_id" value="{{ $choix->matiere_id }}">
                <input type="hidden" name="periode_id" value="{{ $periode->id }}">
                <div><label>{{ __('app.champ.type') }}</label>
                    <select name="type"><option value="devoir">{{ __('app.type.devoir') }}</option><option value="examen">{{ __('app.type.examen') }}</option></select></div>
                <div><label>{{ __('app.champ.date') }}</label><input type="date" name="date" value="{{ now()->format('Y-m-d') }}" required></div>
                <button type="submit">{{ __('app.creer_et_saisir') }}</button>
            </form>
        </div>
    @endif
@endsection
