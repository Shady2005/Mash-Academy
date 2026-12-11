@php
    $svBrandName = \App\Models\AcademySetting::servicesBrandName($currentLocale ?? app()->getLocale(), $academySettings ?? null);
    $svInitials = collect(explode(' ', trim($svBrandName)))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('') ?: 'MS';
@endphp

<span class="d-inline-flex align-items-center gap-2 text-decoration-none">
    @if (! empty($servicesLogoUrl))
        <img src="{{ $servicesLogoUrl }}" alt="{{ $svBrandName }} logo" class="ma-brand-logo">
    @else
        <span class="sv-brand-emblem" aria-hidden="true">{{ $svInitials }}</span>
    @endif
    <span class="ma-brand-name {{ $nameClass ?? '' }}">{{ $svBrandName }}</span>
</span>
