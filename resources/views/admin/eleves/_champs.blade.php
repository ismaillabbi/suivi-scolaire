<div><label>{{ __('app.champ.nom_personne') }}</label><input name="nom" value="{{ old('nom', $eleve->nom ?? '') }}" required></div>
<div><label>{{ __('app.champ.prenom') }}</label><input name="prenom" value="{{ old('prenom', $eleve->prenom ?? '') }}" required></div>
<div><label>{{ __('app.champ.date_naissance') }}</label><input type="date" name="date_naissance" value="{{ old('date_naissance', isset($eleve) ? $eleve->date_naissance->format('Y-m-d') : '') }}" required></div>
<div><label>{{ __('app.onglet.classes') }}</label>
    <select name="classe_id">@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(old('classe_id', $eleve->classe_id ?? $classe?->id ?? null) == $c->id)>{{ $c->annee->cycle->libelle() }} · {{ $c->nom }}</option>@endforeach</select></div>
