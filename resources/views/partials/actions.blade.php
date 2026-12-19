{{-- Boutons Modifier / Supprimer d'une ligne --}}
<div class="actions">
    <a href="{{ $modifier }}">{{ __('app.modifier') }}</a>
    <form method="POST" action="{{ $supprimer }}" onsubmit="return confirm('{{ __('app.confirmer_suppression') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="danger">{{ __('app.supprimer') }}</button>
    </form>
</div>
