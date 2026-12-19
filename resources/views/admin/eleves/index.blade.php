@extends('layouts.app')
@section('titre', __('app.eleves_parents'))

@section('contenu')
    @if ($classes->isEmpty())
        <p>{{ __('app.creer_classe_dabord') }}</p>
    @else
        <form method="GET" class="ligne carte">
            <div><label>{{ __('app.onglet.classes') }}</label>
                <select name="classe" onchange="this.form.submit()">
                    <option value="">{{ __('app.toutes') }}</option>
                    @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($classe?->id === $c->id)>{{ $c->annee->cycle->libelle() }} · {{ $c->nom }}</option>@endforeach
                </select></div>
        </form>
        <div class="carte">
            <form method="POST" action="{{ route('admin.eleves.store') }}" class="ligne">
                @csrf
                @include('admin.eleves._champs', ['eleve' => null])
                <button type="submit">{{ __('app.ajouter') }}</button>
            </form>
        </div>
        <table>
            <tr><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.champ.date_naissance') }}</th><th>{{ __('app.onglet.classes') }}</th><th>{{ __('app.roles.parent') }}</th><th></th></tr>
            @forelse ($eleves as $e)
                <tr><td>{{ $e->nomComplet() }}</td><td>{{ $e->date_naissance->format('d-m-Y') }}</td><td>{{ $e->classe->nom }}</td>
                    <td>{{ $e->parents->map(fn ($p) => $p->nomComplet())->join('، ') ?: '—' }}</td>
                    <td>@include('partials.actions', ['modifier' => route('admin.eleves.edit', $e), 'supprimer' => route('admin.eleves.destroy', $e)])</td></tr>
            @empty
                <tr><td colspan="5">{{ __('app.aucun') }}</td></tr>
            @endforelse
        </table>
    @endif
@endsection
