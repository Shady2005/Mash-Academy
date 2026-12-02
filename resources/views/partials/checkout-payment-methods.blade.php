@php
    $pmLocale = $currentLocale ?? app()->getLocale();
    $inside = $paymentOptions['inside_egypt'] ?? [];
    $outside = $paymentOptions['outside_egypt'] ?? [];
    $allEnabled = $paymentOptions['all_enabled'] ?? [];
    $activeKey = in_array($selectedMethod ?? '', $paymentOptions['enabled_keys'] ?? [], true)
        ? $selectedMethod
        : ($paymentOptions['default_method'] ?? 'instapay');
@endphp

<div class="ma-payment-selector" data-payment-selector>
    {{-- 1. Inside Egypt (داخل مصر) --}}
    <div class="mb-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="small fw-bold text-uppercase text-navy">
                <i class="bi bi-geo-alt-fill me-1" aria-hidden="true"></i>1. {{ __('messages.inside_egypt') }}
                <span class="text-muted fw-normal">({{ $pmLocale === 'ar' ? 'Inside Egypt' : 'داخل مصر' }})</span>
            </span>
        </div>
        <div class="row g-2">
            @foreach ($inside as $method)
                <div class="col-sm-6">
                    <button
                        type="button"
                        class="btn w-100 text-start p-2 px-3 border rounded-3 d-flex align-items-center gap-2 {{ $activeKey === $method['key'] ? 'btn-ma-primary' : 'btn-ma-outline' }}"
                        data-payment-method-btn="{{ $method['key'] }}"
                        aria-pressed="{{ $activeKey === $method['key'] ? 'true' : 'false' }}"
                    >
                        <i class="bi {{ $method['icon'] }} fs-5" aria-hidden="true"></i>
                        <span class="small fw-semibold lh-sm">{{ $method['label'] }}</span>
                    </button>
                </div>
            @endforeach

            {{-- Disabled Fawry Coming Soon Card --}}
            <div class="col-sm-6">
                <button
                    type="button"
                    class="btn w-100 text-start p-2 px-3 border rounded-3 d-flex align-items-center justify-content-between gap-2 opacity-75"
                    style="background-color: var(--ma-surface-subtle); cursor: not-allowed;"
                    disabled
                    aria-disabled="true"
                >
                    <span class="d-flex align-items-center gap-2 small fw-semibold text-muted">
                        <i class="bi bi-shop fs-5" aria-hidden="true"></i>
                        <span>{{ __('messages.fawry_coming_soon') }}</span>
                    </span>
                    <span class="badge bg-black-badge" style="font-size: 0.65rem;">{{ __('messages.coming_soon') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- 2. Outside Egypt (لو أنت خارج مصر) --}}
    <div class="mb-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="small fw-bold text-uppercase text-navy">
                <i class="bi bi-globe2 me-1" aria-hidden="true"></i>2. {{ __('messages.outside_egypt') }}
                <span class="text-muted fw-normal">({{ $pmLocale === 'ar' ? 'Outside Egypt' : 'لو أنت خارج مصر' }})</span>
            </span>
        </div>

        @if (! empty($outside))
            <div class="row g-2 mb-2">
                @foreach ($outside as $method)
                    <div class="col-sm-6">
                        <button
                            type="button"
                            class="btn w-100 text-start p-2 px-3 border rounded-3 d-flex align-items-center gap-2 {{ $activeKey === $method['key'] ? 'btn-ma-primary' : 'btn-ma-outline' }}"
                            data-payment-method-btn="{{ $method['key'] }}"
                            aria-pressed="{{ $activeKey === $method['key'] ? 'true' : 'false' }}"
                        >
                            <i class="bi {{ $method['icon'] }} fs-5" aria-hidden="true"></i>
                            <span class="small fw-semibold lh-sm">{{ $method['label'] }}</span>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Highlighted Bank Transfer / Alternative Contact Note + 1-Click WhatsApp --}}
        <div class="border rounded-3 p-3 small" style="background-color: var(--ma-surface-subtle); border-inline-start: 4px solid #1e3a8a !important;">
            <div class="fw-semibold mb-1">
                <i class="bi bi-bank me-1 text-navy" aria-hidden="true"></i>
                {{ $pmLocale === 'ar' ? 'التحويل البنكي (IBAN / SWIFT)' : 'Direct Bank Transfer (IBAN / SWIFT)' }}
            </div>
            <p class="text-muted mb-2">{{ $paymentOptions['bank_contact_note'] ?? '' }}</p>
            @if (! empty($paymentOptions['bank_whatsapp_url']))
                <a
                    href="{{ $paymentOptions['bank_whatsapp_url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-success btn-sm"
                >
                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ __('messages.request_bank_details_whatsapp') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Active Method Payment Details (QR Code + Copyable ID/Link + Note) --}}
    @foreach ($allEnabled as $method)
        <div
            class="border rounded-4 p-3 p-md-4 text-center mb-3 {{ $activeKey === $method['key'] ? '' : 'd-none' }}"
            style="background-color: var(--ma-surface-subtle);"
            data-payment-method-panel="{{ $method['key'] }}"
        >
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 text-start">
                <span class="badge bg-navy-accent">
                    <i class="bi {{ $method['icon'] }} me-1" aria-hidden="true"></i>{{ $method['label'] }}
                </span>
                @if (($method['key'] ?? '') === 'instapay')
                    @if (($method['source'] ?? 'none') === 'course')
                        <span class="badge bg-navy">{{ __('messages.course_instapay_qr') }}</span>
                    @elseif (($method['source'] ?? 'none') === 'package')
                        <span class="badge bg-navy">{{ __('messages.package_instapay_qr') }}</span>
                    @elseif (($method['source'] ?? 'none') === 'instructor')
                        <span class="badge bg-navy">{{ __('messages.instructor_instapay_qr') }}</span>
                    @elseif (($method['source'] ?? 'none') === 'global')
                        <span class="badge bg-secondary">{{ __('messages.global_instapay_qr') }}</span>
                    @endif
                @endif
            </div>

            @if (! empty($method['note']))
                <p class="small text-muted text-start mb-3">{{ $method['note'] }}</p>
            @endif

            @if (! empty($method['qr_url']))
                <div class="p-3 bg-white rounded-3 border d-inline-block mb-3">
                    <img
                        src="{{ $method['qr_url'] }}"
                        alt="{{ $method['label'] }} QR Code"
                        class="img-fluid rounded"
                        style="max-height: 230px; object-fit: contain;"
                    >
                </div>
            @elseif (empty($method['account_value']))
                <div class="py-4 text-muted small">
                    <i class="bi bi-qr-code fs-1 d-block mb-2" aria-hidden="true"></i>
                    QR code has not been uploaded yet.
                </div>
            @endif

            @if (! empty($method['account_value']))
                <div class="text-start mt-2">
                    <label class="form-label small fw-semibold mb-1">{{ $method['account_label'] }}</label>
                    <div class="input-group input-group-sm">
                        <input
                            type="text"
                            class="form-control fw-semibold"
                            value="{{ $method['account_value'] }}"
                            readonly
                        >
                        <button
                            type="button"
                            class="btn btn-ma-dark"
                            data-copy-text="{{ $method['account_value'] }}"
                        >
                            <i class="bi bi-clipboard me-1" aria-hidden="true"></i>{{ __('messages.copy') }}
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</div>
