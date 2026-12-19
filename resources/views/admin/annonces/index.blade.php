@extends('layouts.app')
@section('titre', __('app.annonces'))

@section('contenu')
    <div class="carte">
        <h3 style="margin-top: 0">{{ __('app.nouvelle_annonce') }}</h3>
        <form method="POST" action="{{ route('admin.annonces.store') }}">
            @csrf
            <div class="ligne" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px">
                <div><label>{{ __('app.champ.titre') }}</label><input name="titre" value="{{ old('titre') }}" required maxlength="150" style="min-width: 320px"></div>
                <div><label>{{ __('app.cible') }}</label>
                    <select name="cible" required>
                        <option value="ecole">{{ __('app.toute_ecole') }}</option>
                        @foreach ($cycles as $cy)<option value="cycle-{{ $cy->id }}" @selected(old('cible') === 'cycle-'.$cy->id)>{{ $cy->libelle() }}</option>@endforeach
                        @foreach ($classes as $cl)<option value="classe-{{ $cl->id }}" @selected(old('cible') === 'classe-'.$cl->id)>{{ $cl->annee->cycle->libelle() }} · {{ $cl->nom }}</option>@endforeach
                    </select></div>
            </div>
            <div style="margin-bottom: 10px"><label>{{ __('app.champ.contenu') }}</label>
                <textarea name="contenu" rows="4" required maxlength="5000" style="width: 100%; padding: 8px; font: inherit">{{ old('contenu') }}</textarea></div>
            <button type="submit">{{ __('app.publier') }}</button>
            <span style="color: #6c7580; margin-inline-start: 10px">{{ __('app.annonce_aide') }}</span>
        </form>
    </div>
    <table>
        <tr><th>{{ __('app.champ.date') }}</th><th>{{ __('app.champ.titre') }}</th><th>{{ __('app.cible') }}</th><th></th></tr>
        @forelse ($annonces as $a)
            <tr><td dir="ltr">{{ $a->date_publication->format('d-m-Y H:i') }}</td>
                <td><strong>{{ $a->titre }}</strong><div style="color: #5a6472; white-space: pre-line">{{ $a->contenu }}</div></td>
                <td>{{ $a->cible() }}</td>
                <td><form method="POST" action="{{ route('admin.annonces.destroy', $a) }}" onsubmit="return confirm('{{ __('app.confirmer_suppression') }}')">@csrf @method('DELETE')<button class="danger" type="submit">{{ __('app.supprimer') }}</button></form></td></tr>
        @empty
            <tr><td colspan="4">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
