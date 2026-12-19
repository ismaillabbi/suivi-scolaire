<div><label>{{ __('app.champ.nom_personne') }}</label><input name="nom" value="{{ old('nom', $compte->nom ?? '') }}" required></div>
<div><label>{{ __('app.champ.prenom') }}</label><input name="prenom" value="{{ old('prenom', $compte->prenom ?? '') }}" required></div>
<div><label>{{ __('app.email') }}</label><input type="email" name="email" value="{{ old('email', $compte->email ?? '') }}" required dir="ltr"></div>
<div><label>{{ __('app.champ.telephone') }}</label><input name="telephone" value="{{ old('telephone', $compte->telephone ?? '') }}" dir="ltr" placeholder="0550123456"></div>
<div><label>{{ __('app.champ.role') }}</label>
    <select name="role">@foreach (['enseignant', 'parent', 'admin'] as $r)<option value="{{ $r }}" @selected(old('role', $compte->role ?? $role ?? 'enseignant') === $r)>{{ __('app.role.'.$r) }}</option>@endforeach</select></div>
<div><label>{{ __('app.langue') }}</label>
    <select name="langue">@foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $code => $nom)<option value="{{ $code }}" @selected(old('langue', $compte->langue ?? 'ar') === $code)>{{ $nom }}</option>@endforeach</select></div>
<div><label>{{ __('app.mot_de_passe') }}{{ isset($compte) ? ' ('.__('app.vide_garde').')' : '' }}</label><input type="password" name="password" {{ isset($compte) ? '' : 'required' }} minlength="8" dir="ltr" autocomplete="new-password"></div>
