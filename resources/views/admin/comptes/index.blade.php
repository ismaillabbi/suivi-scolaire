@extends('layouts.app')
@section('titre', __('app.comptes'))

@section('contenu')
    <div class="onglets">
        @foreach (['enseignant', 'parent', 'admin'] as $r)
            <a href="{{ route('admin.comptes.index', ['role' => $r]) }}" class="{{ $role === $r ? 'actif' : '' }}">{{ __('app.roles.'.$r) }}</a>
        @endforeach
    </div>
    <div class="carte">
        <form method="POST" action="{{ route('admin.comptes.store') }}" class="ligne">
            @csrf
            @include('admin.comptes._champs', ['compte' => null])
            <button type="submit">{{ __('app.ajouter') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.email') }}</th><th>{{ __('app.champ.telephone') }}</th><th>{{ __('app.langue') }}</th>
            @if ($role === 'parent')<th>{{ __('app.enfants') }}</th>@elseif ($role === 'enseignant')<th>{{ __('app.affectations') }}</th>@endif<th></th></tr>
        @forelse ($comptes as $c)
            <tr><td>{{ $c->nomComplet() }}</td><td dir="ltr">{{ $c->email }}</td><td dir="ltr">{{ $c->telephone }}</td><td>{{ strtoupper($c->langue) }}</td>
                @if ($role === 'parent')<td>{{ $c->enfants_count }}</td>@elseif ($role === 'enseignant')<td>{{ $c->enseignements_count }}</td>@endif
                <td>@include('partials.actions', ['modifier' => route('admin.comptes.edit', $c), 'supprimer' => route('admin.comptes.destroy', $c)])</td></tr>
        @empty
            <tr><td colspan="6">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
