@php
    $isServicesContext = $activeMode === 'services';
@endphp
<div class="ma-mode-switcher" role="group" aria-label="Platform Mode Switcher">
    <a
        href="{{ route('home') }}"
        class="ma-mode-pill {{ ! $isServicesContext ? 'is-academic-active' : '' }}"
        aria-current="{{ ! $isServicesContext ? 'page' : 'false' }}"
    >
        <span aria-hidden="true">🎓</span>
        <span>{{ __('messages.academic_mode') }}</span>
    </a>
    <a
        href="{{ route('services.index') }}"
        class="ma-mode-pill {{ $isServicesContext ? 'is-services-active' : '' }}"
        aria-current="{{ $isServicesContext ? 'page' : 'false' }}"
    >
        <span aria-hidden="true">💼</span>
        <span>{{ __('messages.services_mode') }}</span>
    </a>
</div>
