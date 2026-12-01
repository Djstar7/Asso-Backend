{{-- Encart « Commandez dans l'application » de la vitrine. Sur téléphone, les boutons sont dans la barre du bas. --}}
<div class="card inapp">
    <h2>{{ __('share.in_app_title') }}</h2>
    <p>{{ $text }}</p>
    @if($platform === 'desktop')
        <div class="stores">
            <a class="btn primary" href="{{ $androidStoreUrl }}" target="_blank" rel="noopener">{{ __('share.get_android') }}</a>
            <a class="btn secondary" href="{{ $iosStoreUrl }}" target="_blank" rel="noopener">{{ __('share.get_ios') }}</a>
        </div>
    @endif
</div>
