@extends('layouts.app')
@section('titre', __('app.type.'.$evaluation->type).' · '.$evaluation->matiere->nom.' · '.$evaluation->classe->nom)

@section('contenu')
    <div class="carte">
        {{ __('app.champ.date') }} : {{ $evaluation->date->format('d-m-Y') }} · {{ $evaluation->periode->nom }} · {{ __('app.bareme', ['note' => $evaluation->noteMax()]) }}
        @if ($stats)
            <p>{{ __('app.stats', ['moyenne' => $stats['moyenne'], 'min' => $stats['min'], 'max' => $stats['max']]) }}</p>
        @endif
        @if ($sansNote > 0)<p class="message erreur" style="margin: 8px 0">{{ __('app.eleves_sans_note', ['n' => $sansNote]) }}</p>@endif
        @if ($evaluation->publiee)
            <form method="POST" action="{{ route('admin.evaluations.depublier', $evaluation) }}" class="ligne">@csrf
                <span class="badge vert">{{ __('app.publiee') }}</span>
                <button type="submit" style="background: #6c7580">{{ __('app.depublier') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.evaluations.publier', $evaluation) }}" onsubmit="return confirm('{{ __('app.confirmer_publication') }}')">@csrf
                <button type="submit">{{ __('app.publier') }}</button> <span style="color: #6c7580">{{ __('app.publier_aide') }}</span>
            </form>
        @endif
    </div>
    <table>
        <tr><th>{{ __('app.champ.nom') }}</th><th class="num">{{ __('app.note_sur', ['max' => $evaluation->noteMax()]) }}</th></tr>
        @forelse ($notes as $n)
            <tr><td>{{ $n->eleve->nomComplet() }}</td><td class="num">{{ rtrim(rtrim(number_format($n->valeur, 2, '.', ''), '0'), '.') }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
    <p><a href="{{ route('admin.evaluations.index') }}">{{ __('app.retour') }}</a></p>
@endsection
