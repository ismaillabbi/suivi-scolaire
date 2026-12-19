@extends('layouts.app')
@section('titre', __('app.absences'))

@section('contenu')
    @if ($affectations->isEmpty())
        <div class="carte">{{ __('app.aucune_affectation') }}</div>
    @else
        {{-- 1) Choisir la séance --}}
        <form method="GET" class="ligne carte">
            <div><label>{{ __('app.onglet.classes') }} · {{ __('app.champ.matiere') }}</label>
                <select onchange="var v=this.value.split('-'); this.form.classe.value=v[0]; this.form.matiere.value=v[1]; this.form.submit()">
                    @foreach ($affectations as $a)<option value="{{ $a->classe_id }}-{{ $a->matiere_id }}" @selected($a->is($choix))>{{ $a->classe->nom }} · {{ $a->matiere->nom }}</option>@endforeach
                </select></div>
            <input type="hidden" name="classe" value="{{ $choix->classe_id }}"><input type="hidden" name="matiere" value="{{ $choix->matiere_id }}">
            <div><label>{{ __('app.champ.date') }}</label><input type="date" name="date" value="{{ $date }}" max="{{ now()->format('Y-m-d') }}"></div>
            <div><label>{{ __('app.champ.heure_debut') }}</label><input type="time" name="heure_debut" value="{{ $debut }}"></div>
            <div><label>{{ __('app.champ.heure_fin') }}</label><input type="time" name="heure_fin" value="{{ $fin }}"></div>
            <button type="submit" style="background: #6c7580">{{ __('app.afficher') }}</button>
        </form>

        {{-- 2) Cocher les absents et valider --}}
        <form method="POST" action="{{ route('enseignant.absences.store') }}">
            @csrf
            @foreach (['classe_id' => $choix->classe_id, 'matiere_id' => $choix->matiere_id, 'date' => $date, 'heure_debut' => $debut, 'heure_fin' => $fin] as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <table>
                <tr><th>#</th><th>{{ __('app.champ.nom') }}</th><th class="num">{{ __('app.absent') }}</th><th>{{ __('app.champ.etat') }}</th></tr>
                @forelse ($eleves as $i => $eleve)
                    @php $statut = $absents[$eleve->id] ?? null; @endphp
                    <tr><td>{{ $i + 1 }}</td><td>{{ $eleve->nomComplet() }}</td>
                        <td class="num">
                            <input type="checkbox" name="absents[]" value="{{ $eleve->id }}" @checked($statut) style="min-width: 0; width: 22px; height: 22px"
                                   @disabled($statut && $statut !== 'non_justifiee')>
                            {{-- Une absence en cours de justification ne peut plus être décochée : on la garde cochée. --}}
                            @if ($statut && $statut !== 'non_justifiee')<input type="hidden" name="absents[]" value="{{ $eleve->id }}">@endif
                        </td>
                        <td>@if ($statut)<span class="badge {{ ['non_justifiee' => 'rouge', 'en_attente' => 'orange', 'justifiee' => 'vert', 'refusee' => 'rouge'][$statut] }}">{{ __('app.statut.'.$statut) }}</span>@else<span class="badge gris">{{ __('app.present') }}</span>@endif</td></tr>
                @empty
                    <tr><td colspan="4">{{ __('app.aucun') }}</td></tr>
                @endforelse
            </table>
            <p><button type="submit">{{ __('app.valider_appel') }}</button> <span style="color: #6c7580">{{ __('app.appel_aide') }}</span></p>
        </form>
    @endif
@endsection
