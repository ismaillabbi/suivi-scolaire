@extends('layouts.app')
@section('titre', __('app.structure'))

@section('contenu')
    @include('partials.onglets')
    <div class="carte">
        <form method="POST" action="{{ route('admin.cycles.store') }}" class="ligne">
            @csrf
            <div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom') }}" required></div>
            <div><label>{{ __('app.champ.note_max') }}</label>
                <select name="note_max"><option value="10">10</option><option value="20" selected>20</option></select></div>
            <button type="submit">{{ __('app.ajouter') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.champ.note_max') }}</th><th>{{ __('app.onglet.annees') }}</th><th></th></tr>
        @forelse ($cycles as $cycle)
            <tr>
                <td>{{ $cycle->libelle() }}</td><td>{{ $cycle->note_max }}</td><td>{{ $cycle->annees_count }}</td>
                <td>@include('partials.actions', ['modifier' => route('admin.cycles.edit', $cycle), 'supprimer' => route('admin.cycles.destroy', $cycle)])</td>
            </tr>
        @empty
            <tr><td colspan="4">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
