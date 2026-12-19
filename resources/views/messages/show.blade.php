@extends('layouts.app')
@section('titre', $conversation->parent->nomComplet().' · '.$conversation->eleve->nomComplet())

@section('contenu')
    <p><a href="{{ route('messages.index') }}">{{ __('app.retour') }}</a></p>
    <div class="carte" style="display: flex; flex-direction: column; gap: 10px">
        @foreach ($conversation->messages as $m)
            @php($moi = $m->expediteur_id === auth()->id())
            {{-- Mes messages d'un côté, ceux du parent de l'autre (comme une messagerie). --}}
            <div style="align-self: {{ $moi ? 'flex-end' : 'flex-start' }}; max-width: 70%; background: {{ $moi ? '#1f5fae' : '#eef2f8' }}; color: {{ $moi ? '#fff' : '#212529' }}; padding: 10px 14px; border-radius: 12px">
                <div style="white-space: pre-line">{{ $m->contenu }}</div>
                <small style="opacity: .75" dir="ltr">{{ $m->date_envoi->format('d-m-Y H:i') }}</small>
            </div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('messages.repondre', $conversation) }}" class="carte">
        @csrf
        <textarea name="contenu" rows="3" required maxlength="2000" style="width: 100%; padding: 8px; font: inherit" placeholder="{{ __('app.votre_reponse') }}"></textarea>
        <button type="submit" style="margin-top: 8px">{{ __('app.envoyer') }}</button>
    </form>
@endsection
