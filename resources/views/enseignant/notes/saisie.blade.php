@extends('layouts.app')
@section('titre', __('app.type.'.$evaluation->type).' · '.$evaluation->matiere->nom.' · '.$evaluation->classe->nom)

@section('contenu')
    <div class="carte">
        {{ __('app.champ.date') }} : {{ $evaluation->date->format('d-m-Y') }} · {{ $evaluation->periode->nom }} ·
        {{ __('app.bareme', ['note' => $evaluation->noteMax()]) }}
        @if ($evaluation->publiee)
            <p><span class="badge vert">{{ __('app.publiee') }}</span> {{ __('app.evaluation_publiee_figee') }}</p>
        @else
            <p style="color: #6c7580; margin-bottom: 0">{{ __('app.aide_saisie') }}</p>
        @endif
    </div>
    <form method="POST" action="{{ route('enseignant.notes.enregistrer', $evaluation) }}">
        @csrf
        @method('PUT')
        <table>
            <tr><th>#</th><th>{{ __('app.champ.nom') }}</th><th>{{ __('app.note_sur', ['max' => $evaluation->noteMax()]) }}</th></tr>
            @forelse ($eleves as $i => $eleve)
                <tr><td>{{ $i + 1 }}</td><td>{{ $eleve->nomComplet() }}</td>
                    <td><input type="number" name="notes[{{ $eleve->id }}]" step="0.25" min="0" max="{{ $evaluation->noteMax() }}" dir="ltr"
                               value="{{ old('notes.'.$eleve->id, isset($notes[$eleve->id]) ? rtrim(rtrim($notes[$eleve->id], '0'), '.') : '') }}"
                               @disabled($evaluation->publiee) style="min-width: 110px; width: 110px"></td></tr>
            @empty
                <tr><td colspan="3">{{ __('app.aucun') }}</td></tr>
            @endforelse
        </table>
        @unless ($evaluation->publiee)
            <p><button type="submit">{{ __('app.enregistrer_notes') }}</button></p>
        @endunless
    </form>
    <p><a href="{{ route('enseignant.notes.index', ['classe' => $evaluation->classe_id, 'matiere' => $evaluation->matiere_id, 'periode' => $evaluation->periode_id]) }}">{{ __('app.retour') }}</a></p>
@endsection
