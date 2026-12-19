<div><label>{{ __('app.champ.nom') }}</label><input name="nom" value="{{ old('nom', $periode->nom ?? '') }}" required></div>
<div><label>{{ __('app.champ.date_debut') }}</label><input type="date" name="date_debut" value="{{ old('date_debut', isset($periode) ? $periode->date_debut->format('Y-m-d') : '') }}" required></div>
<div><label>{{ __('app.champ.date_fin') }}</label><input type="date" name="date_fin" value="{{ old('date_fin', isset($periode) ? $periode->date_fin->format('Y-m-d') : '') }}" required></div>
<div><label>{{ __('app.champ.annee_scolaire') }}</label><input name="annee_scolaire" value="{{ old('annee_scolaire', $periode->annee_scolaire ?? '2026/2027') }}" required dir="ltr"></div>
