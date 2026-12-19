{{-- Onglets de la structure de l'école --}}
<div class="onglets">
    @foreach (['cycles', 'annees', 'classes', 'matieres', 'programme', 'periodes'] as $o)
        <a href="{{ route('admin.'.$o.'.index') }}" class="{{ request()->routeIs('admin.'.$o.'.*') ? 'actif' : '' }}">{{ __('app.onglet.'.$o) }}</a>
    @endforeach
</div>
