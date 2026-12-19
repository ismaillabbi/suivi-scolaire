@extends('layouts.app')
@section('titre', __('app.justifications'))

@section('contenu')
    <div class="onglets">
        @foreach (['en_attente', 'non_justifiee', 'justifiee', 'refusee'] as $s)
            <a href="{{ route('admin.absences.index', ['statut' => $s, 'classe' => $classeId ?: null]) }}" class="{{ $statut === $s ? 'actif' : '' }}">{{ __('app.statut.'.$s) }} ({{ $compteurs[$s] ?? 0 }})</a>
        @endforeach
    </div>
    <form method="GET" class="ligne carte">
        <input type="hidden" name="statut" value="{{ $statut }}">
        <div><label>{{ __('app.onglet.classes') }}</label>
            <select name="classe" onchange="this.form.submit()">
                <option value="">{{ __('app.toutes') }}</option>
                @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($classeId === $c->id)>{{ $c->nom }}</option>@endforeach
            </select></div>
    </form>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.onglet.classes') }}</th><th>{{ __('app.champ.date') }}</th><th>{{ __('app.seance') }}</th><th>{{ __('app.champ.matiere') }}</th>
            @if ($statut !== 'non_justifiee')<th>{{ __('app.champ.motif') }}</th>@endif<th></th></tr>
        @forelse ($absences as $a)
            <tr><td>{{ $a->eleve->nomComplet() }}</td><td>{{ $a->eleve->classe->nom }}</td><td>{{ $a->date->format('d-m-Y') }}</td><td dir="ltr">{{ $a->seance() }}</td><td>{{ $a->matiere->nom }}</td>
                @if ($statut !== 'non_justifiee')
                    <td>{{ $a->motif }} @if ($a->justificatif)<br><a href="{{ route('admin.absences.justificatif', $a) }}" target="_blank">{{ __('app.voir_justificatif') }}</a>@endif</td>
                @endif
                <td>
                    @if ($a->statut === 'en_attente')
                        <div class="actions">
                            <form method="POST" action="{{ route('admin.absences.valider', $a) }}">@csrf<button type="submit" style="background: #228b54">{{ __('app.accepter') }}</button></form>
                            <form method="POST" action="{{ route('admin.absences.refuser', $a) }}">@csrf<button type="submit" style="background: #c43030">{{ __('app.refuser') }}</button></form>
                        </div>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="7">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
    <p style="color: #6c7580">{{ __('app.justification_aide') }}</p>
@endsection
