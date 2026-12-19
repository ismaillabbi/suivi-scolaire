<div><label>{{ __('app.champ.annee') }}</label>
    <select name="annee_id">@foreach ($annees as $a)<option value="{{ $a->id }}" @selected(old('annee_id', $classe->annee_id ?? null) == $a->id)>{{ $a->cycle->libelle() }} · {{ $a->nom }}</option>@endforeach</select></div>
<div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom', $classe->nom ?? '') }}" required placeholder="4AM-2"></div>
<div><label>{{ __('app.champ.filiere') }}</label><input name="filiere" value="{{ old('filiere', $classe->filiere ?? '') }}"></div>
<div><label>{{ __('app.champ.annee_scolaire') }}</label><input name="annee_scolaire" value="{{ old('annee_scolaire', $classe->annee_scolaire ?? '2026/2027') }}" required dir="ltr"></div>
