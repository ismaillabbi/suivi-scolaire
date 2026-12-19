@extends('layouts.app')
@section('titre', __('app.releve'))

@section('contenu')
    @if (! $classe || ! $periode)
        <div class="carte">{{ __('app.aucune_periode') }}</div>
    @else
        <form method="GET" class="ligne carte">
            <div><label>{{ __('app.onglet.classes') }}</label>
                <select name="classe" onchange="this.form.submit()">@foreach ($classes as $c)<option value="{{ $c->id }}" @selected($c->is($classe))>{{ $c->nom }}</option>@endforeach</select></div>
            <div><label>{{ __('app.champ.periode') }}</label>
                <select name="periode" onchange="this.form.submit()">@foreach ($periodes as $p)<option value="{{ $p->id }}" @selected($p->is($periode))>{{ $p->nom }}</option>@endforeach</select></div>
            <p style="margin: 0; color: #6c7580">{{ __('app.releve_aide') }}</p>
        </form>
        <div style="overflow-x: auto">
        <table>
            <tr><th>{{ __('app.champ.nom') }}</th>
                @foreach ($matieres as $m)<th class="num">{{ $m->nom }}<br><small>{{ __('app.coef_court') }} {{ rtrim(rtrim($m->pivot->coefficient, '0'), '.') }}</small></th>@endforeach
                <th class="num">{{ __('app.moyenne_generale') }}</th></tr>
            @forelse ($lignes as $l)
                @php $parMatiere = $l['resultat']['matieres']->keyBy(fn ($x) => $x['matiere']->id); @endphp
                <tr><td>{{ $l['eleve']->nomComplet() }}</td>
                    @foreach ($matieres as $m)<td class="num">{{ $parMatiere[$m->id]['moyenne'] ?? '—' }}</td>@endforeach
                    <td class="num"><strong>{{ $l['resultat']['generale'] ?? '—' }}</strong></td></tr>
            @empty
                <tr><td colspan="{{ $matieres->count() + 2 }}">{{ __('app.aucun') }}</td></tr>
            @endforelse
        </table>
        </div>
    @endif
@endsection
