@extends('layouts.app')
@section('titre', __('app.structure'))

@section('contenu')
    @include('partials.onglets')
    @if (! $annee)
        <p>{{ __('app.creer_annee_dabord') }}</p>
    @else
        <form method="GET" class="ligne carte">
            <div><label>{{ __('app.champ.annee') }}</label>
                <select name="annee" onchange="this.form.submit()">
                    @foreach ($annees as $a)<option value="{{ $a->id }}" @selected($a->id === $annee->id)>{{ $a->cycle->libelle() }} · {{ $a->nom }}</option>@endforeach
                </select></div>
            <p style="margin: 0">{{ __('app.bareme', ['note' => $annee->cycle->note_max]) }}</p>
        </form>
        <div class="carte">
            <form method="POST" action="{{ route('admin.programme.store') }}" class="ligne">
                @csrf
                <input type="hidden" name="annee_id" value="{{ $annee->id }}">
                <div><label>{{ __('app.champ.matiere') }}</label>
                    <select name="matiere_id">@foreach ($matieres as $m)<option value="{{ $m->id }}">{{ $m->nom }}</option>@endforeach</select></div>
                <div><label>{{ __('app.champ.coefficient') }}</label><input type="number" name="coefficient" step="0.5" min="0.5" max="10" value="{{ old('coefficient', 1) }}" required></div>
                <button type="submit">{{ __('app.ajouter_ou_modifier') }}</button>
            </form>
        </div>
        <table>
            <tr><th>{{ __('app.champ.matiere') }}</th><th>{{ __('app.champ.coefficient') }}</th><th></th></tr>
            @forelse ($programme as $m)
                <tr><td>{{ $m->nom }}</td><td>{{ rtrim(rtrim($m->pivot->coefficient, '0'), '.') }}</td>
                    <td><form method="POST" action="{{ route('admin.programme.destroy', [$annee, $m]) }}">@csrf @method('DELETE')<button class="danger">{{ __('app.retirer') }}</button></form></td></tr>
            @empty
                <tr><td colspan="3">{{ __('app.aucun') }}</td></tr>
            @endforelse
        </table>
    @endif
@endsection
