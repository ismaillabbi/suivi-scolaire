@extends('layouts.app')
@section('titre', __('app.tableau_de_bord'))

@section('contenu')
    <div class="chiffres">
        @foreach ($chiffres as $cle => $valeur)
            <div class="carte"><span>{{ __('app.chiffre.'.$cle) }}</span><strong>{{ $valeur }}</strong></div>
        @endforeach
    </div>

    <div class="carte">
        <h3 style="margin-top: 0">{{ __('app.absences_7_jours') }}</h3>
        {{-- Graphique en barres en HTML/CSS simple : la hauteur de chaque barre est proportionnelle au nombre d'absences. --}}
        <div style="display: flex; align-items: flex-end; gap: 14px; height: 160px; padding-top: 10px">
            @foreach ($parJour as $j)
                <div style="flex: 1; text-align: center">
                    <div style="font-weight: bold">{{ $j['n'] }}</div>
                    <div style="height: {{ max(3, round(120 * $j['n'] / $maxJour)) }}px; background: #1f5fae; border-radius: 6px 6px 0 0"></div>
                    <small dir="ltr">{{ $j['jour']->format('d/m') }}</small>
                </div>
            @endforeach
        </div>
    </div>

    <h3>{{ __('app.par_classe') }} @if ($periode)<small style="color: #6c7580">({{ $periode->nom }})</small>@endif</h3>
    <table>
        <tr><th>{{ __('app.onglet.classes') }}</th><th class="num">{{ __('app.chiffre.eleves') }}</th><th class="num">{{ __('app.absences_mois') }}</th><th class="num">{{ __('app.moyenne_generale') }}</th></tr>
        @forelse ($classes as $l)
            <tr><td>{{ $l['classe']->annee->cycle->libelle() }} · {{ $l['classe']->nom }}</td><td class="num">{{ $l['eleves'] }}</td><td class="num">{{ $l['absences_mois'] }}</td>
                <td class="num">@if ($l['moyenne'] !== null)<span class="badge {{ $l['moyenne'] >= $l['note_max'] / 2 ? 'vert' : 'rouge' }}">{{ $l['moyenne'] }} / {{ $l['note_max'] }}</span>@else — @endif</td></tr>
        @empty
            <tr><td colspan="4">{{ __('app.aucun') }}</td></tr>
        @endforelse
    </table>
@endsection
