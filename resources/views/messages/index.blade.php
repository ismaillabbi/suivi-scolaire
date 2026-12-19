@extends('layouts.app')
@section('titre', __('app.messages'))

@section('contenu')
    <div class="carte">
        <h3 style="margin-top: 0">{{ __('app.nouveau_message') }}</h3>
        <form method="POST" action="{{ route('messages.store') }}">
            @csrf
            <div style="margin-bottom: 10px"><label>{{ __('app.destinataire') }}</label>
                <select name="destinataire" required>
                    <option value=""></option>
                    @foreach ($destinataires as $d)
                        <option value="{{ $d['parent']->id }}-{{ $d['eleve']->id }}" @selected(old('destinataire') === $d['parent']->id.'-'.$d['eleve']->id)>
                            {{ $d['parent']->nomComplet() }} · {{ __('app.parent_de') }} {{ $d['eleve']->nomComplet() }} ({{ $d['eleve']->classe->nom }})
                        </option>
                    @endforeach
                </select></div>
            <div style="margin-bottom: 10px"><label>{{ __('app.champ.contenu') }}</label>
                <textarea name="contenu" rows="3" required maxlength="2000" style="width: 100%; padding: 8px; font: inherit">{{ old('contenu') }}</textarea></div>
            <button type="submit">{{ __('app.envoyer') }}</button>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.role.parent') }}</th><th>{{ __('app.champ.eleve') }}</th><th>{{ __('app.champ.date') }}</th><th class="num">{{ __('app.non_lus') }}</th><th></th></tr>
        @forelse ($conversations as $c)
            <tr><td>{{ $c->parent->nomComplet() }}</td><td>{{ $c->eleve->nomComplet() }} ({{ $c->eleve->classe->nom }})</td>
                <td dir="ltr">{{ $c->updated_at->format('d-m-Y H:i') }}</td>
                <td class="num">@if ($nonLus[$c->id])<span class="badge orange">{{ $nonLus[$c->id] }}</span>@endif</td>
                <td><a href="{{ route('messages.show', $c) }}">{{ __('app.ouvrir') }}</a></td></tr>
        @empty
            <tr><td colspan="5">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
