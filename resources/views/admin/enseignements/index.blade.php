@extends('layouts.app')
@section('titre', __('app.affectations'))

@section('contenu')
    <div class="carte">
        @if ($enseignants->isEmpty() || $classes->isEmpty())
            {{ __('app.affectation_prealable') }}
        @else
            <form method="POST" action="{{ route('admin.enseignements.store') }}" class="ligne">
                @csrf
                <div><label>{{ __('app.roles.enseignant') }}</label>
                    <select name="enseignant_id">@foreach ($enseignants as $e)<option value="{{ $e->id }}" @selected(old('enseignant_id') == $e->id)>{{ $e->nomComplet() }}</option>@endforeach</select></div>
                <div><label>{{ __('app.onglet.classes') }}</label>
                    <select name="classe_id">@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(old('classe_id') == $c->id)>{{ $c->annee->cycle->libelle() }} · {{ $c->nom }}</option>@endforeach</select></div>
                <div><label>{{ __('app.champ.matiere') }}</label>
                    <select name="matiere_id">@foreach ($matieres as $m)<option value="{{ $m->id }}" @selected(old('matiere_id') == $m->id)>{{ $m->nom }}</option>@endforeach</select></div>
                <button type="submit">{{ __('app.affecter') }}</button>
            </form>
            <p style="color: #6c7580; font-size: 14px; margin-bottom: 0">{{ __('app.affectation_aide') }}</p>
        @endif
    </div>
    <table>
        <tr><th>{{ __('app.onglet.classes') }}</th><th>{{ __('app.champ.matiere') }}</th><th>{{ __('app.roles.enseignant') }}</th><th></th></tr>
        @forelse ($affectations as $a)
            <tr><td>{{ $a->classe->nom }}</td><td>{{ $a->matiere->nom }}</td><td>{{ $a->enseignant->nomComplet() }}</td>
                <td><form method="POST" action="{{ route('admin.enseignements.destroy', [$a->enseignant_id, $a->classe_id, $a->matiere_id]) }}">@csrf @method('DELETE')<button class="danger">{{ __('app.retirer') }}</button></form></td></tr>
        @empty
            <tr><td colspan="4">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
