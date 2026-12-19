@extends('layouts.app')
@section('titre', $eleve->nomComplet())

@section('contenu')
    <div class="carte">
        <form method="POST" action="{{ route('admin.eleves.update', $eleve) }}" class="ligne">
            @csrf
            @method('PUT')
            @include('admin.eleves._champs', ['classe' => null])
            <button type="submit">{{ __('app.enregistrer') }}</button>
            <a href="{{ route('admin.eleves.index') }}">{{ __('app.annuler') }}</a>
        </form>
    </div>

    {{-- Parents liés à l'élève (table parent_eleve) --}}
    <h2>{{ __('app.parents_de_eleve') }}</h2>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.champ.lien') }}</th><th>{{ __('app.champ.telephone') }}</th><th></th></tr>
        @forelse ($eleve->parents as $p)
            <tr><td>{{ $p->nomComplet() }}</td><td>{{ __('app.lien.'.$p->pivot->lien) }}</td><td dir="ltr">{{ $p->telephone }}</td>
                <td><form method="POST" action="{{ route('admin.eleves.parents.destroy', [$eleve, $p]) }}">@csrf @method('DELETE')<button class="danger">{{ __('app.retirer') }}</button></form></td></tr>
        @empty
            <tr><td colspan="4">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
    <div class="carte" style="margin-top: 16px">
        @if ($parents->isEmpty())
            {{ __('app.creer_parent_dabord') }} <a href="{{ route('admin.comptes.index', ['role' => 'parent']) }}">{{ __('app.comptes') }}</a>
        @else
            <form method="POST" action="{{ route('admin.eleves.parents.store', $eleve) }}" class="ligne">
                @csrf
                <div><label>{{ __('app.roles.parent') }}</label>
                    <select name="parent_id">@foreach ($parents as $p)<option value="{{ $p->id }}">{{ $p->nomComplet() }} ({{ $p->email }})</option>@endforeach</select></div>
                <div><label>{{ __('app.champ.lien') }}</label>
                    <select name="lien">@foreach (['pere', 'mere', 'tuteur'] as $l)<option value="{{ $l }}">{{ __('app.lien.'.$l) }}</option>@endforeach</select></div>
                <button type="submit">{{ __('app.lier_parent') }}</button>
            </form>
        @endif
    </div>
@endsection
