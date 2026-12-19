<!DOCTYPE html>
{{-- dir="rtl" pour l'arabe, dir="ltr" pour le français et l'anglais --}}
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.nom_app') }}</title>
    <style>
        body { font-family: Tahoma, Arial, sans-serif; background: #f4f6fa; color: #212529; margin: 0; }
        .barre { background: #1f5fae; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .barre a { color: #fff; margin-inline-start: 12px; text-decoration: none; }
        .barre a.actif { font-weight: bold; text-decoration: underline; }
        main { padding: 24px; }
    </style>
</head>
<body>
    <div class="barre">
        <strong>{{ __('app.nom_app') }}</strong>
        <span>
            {{ __('app.langue') }} :
            <a href="{{ route('langue', 'ar') }}" class="{{ app()->getLocale() === 'ar' ? 'actif' : '' }}">العربية</a>
            <a href="{{ route('langue', 'fr') }}" class="{{ app()->getLocale() === 'fr' ? 'actif' : '' }}">Français</a>
            <a href="{{ route('langue', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'actif' : '' }}">English</a>
        </span>
    </div>
    <main>@yield('contenu')</main>
</body>
</html>
