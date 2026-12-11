@extends('layouts.services')

@php
    $locale = $currentLocale ?? app()->getLocale();
    $servicesBrandName = \App\Models\AcademySetting::servicesBrandName($locale, $academySettings ?? null);
@endphp

@section('title', __('messages.services_hub'))

@section('content')
    {{-- Crimson & Black Hero Section --}}
    <section class="sv-hero py-5">
        <div class="container py-lg-4">
            <div class="row align-items-center gy-4">
                <div class="col-lg-8">
                    <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background-color: rgba(220, 38, 38, 0.25); color: #fecaca; border: 1px solid rgba(248, 113, 113, 0.4);">
                        <i class="bi bi-briefcase-fill me-1" aria-hidden="true"></i>{{ $servicesBrandName }}
                    </span>
                    <h1 class="display-5 fw-bold mb-3 text-white">
                        {{ $locale === 'ar' ? 'حوّل أفكارك إلى مشاريع حقيقية مع فريقنا المتخصص' : 'Build Production-Ready Projects with Our Expert Team' }}
                    </h1>
                    <p class="lead mb-4" style="color: rgba(255, 255, 255, 0.82); max-width: 42rem;">
                        {{ $locale === 'ar'
                            ? 'تطوير مواقع، تطبيقات موبايل، تصميم واجهات UI/UX، قواعد بيانات، وإنتاج فيديو باحترافية عالية وتسليم موثوق داخل وخارج مصر.'
                            : 'Web development, mobile apps, UI/UX design, databases, video production, and technical consulting — delivered end-to-end by our verified specialists.' }}
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#services-catalog" class="btn btn-sv-primary btn-lg px-4">
                            <i class="bi bi-grid-fill me-2" aria-hidden="true"></i>{{ __('messages.explore_services') }}
                        </a>
                        @if ($customQuoteWhatsApp)
                            <a href="{{ $customQuoteWhatsApp }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                                <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>{{ __('messages.request_custom_project') }}
                            </a>
                        @else
                            <a href="{{ route('services.index', ['category' => 'consult']) }}#services-catalog" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                                <i class="bi bi-chat-dots me-2" aria-hidden="true"></i>{{ __('messages.request_custom_project') }}
                            </a>
                        @endif
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="rounded-4 p-4" style="background: rgba(15, 15, 15, 0.72); border: 1px solid rgba(255, 255, 255, 0.14);">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="sv-brand-emblem">
                                <i class="bi bi-shield-check fs-5" aria-hidden="true"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-white">{{ $locale === 'ar' ? 'تسليم مضمون ومتابعة خطوة بخطوة' : 'Tracked 4-Step Delivery' }}</div>
                                <div class="small" style="color: rgba(255,255,255,0.72);">{{ $locale === 'ar' ? 'من مراجعة الدفع حتى التسليم النهائي' : 'From payment review to final handoff' }}</div>
                            </div>
                        </div>
                        <ul class="list-unstyled small mb-0 d-flex flex-column gap-2" style="color: rgba(255, 255, 255, 0.85);">
                            <li><i class="bi bi-check-circle-fill text-danger me-2" aria-hidden="true"></i>{{ $locale === 'ar' ? 'دفع مرن داخل مصر (إنستا باي، تيلدا، محافظ إلكترونية)' : 'Inside Egypt: InstaPay, Telda & E-Wallets' }}</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2" aria-hidden="true"></i>{{ $locale === 'ar' ? 'دفع دولي (باي بال، بينانس باي، تحويل بنكي)' : 'Outside Egypt: PayPal, Binance Pay & Bank Transfer' }}</li>
                            <li><i class="bi bi-check-circle-fill text-danger me-2" aria-hidden="true"></i>{{ $locale === 'ar' ? 'حساب موحّد للدورات والخدمات مع متابعة مباشرة' : 'Single account across Academic & Services Hub' }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Catalog Filter & Search --}}
    <section id="services-catalog" class="py-5">
        <div class="container">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="h3 fw-bold mb-1">{{ __('messages.explore_services') }}</h2>
                    <p class="text-muted small mb-0">
                        {{ $locale === 'ar' ? 'اختر الخدمة المناسبة وابدأ مشروعك مباشرةً مع أحد متخصصينا.' : 'Choose a service below to review deliverables, pricing, and submit your project brief.' }}
                    </p>
                </div>
                <form method="GET" action="{{ route('services.index') }}" class="d-flex gap-2" style="max-width: 340px; width: 100%;">
                    @if ($selectedCategory !== '')
                        <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="{{ $locale === 'ar' ? 'ابحث عن خدمة...' : 'Search services...' }}"
                            aria-label="Search services"
                        >
                        <button type="submit" class="btn btn-sv-primary">{{ $locale === 'ar' ? 'بحث' : 'Search' }}</button>
                    </div>
                </form>
            </div>

            {{-- Category Filter Pills --}}
            <div class="d-flex flex-wrap gap-2 mb-4" role="tablist" aria-label="Service categories">
                <a
                    href="{{ route('services.index', array_filter(['q' => $search])) }}"
                    class="btn btn-sm rounded-pill px-3 {{ $selectedCategory === '' ? 'btn-sv-primary' : 'btn-sv-outline' }}"
                >
                    <i class="bi bi-grid me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'الكل' : 'All' }}
                </a>
                @foreach ($categories as $catKey => $catMeta)
                    <a
                        href="{{ route('services.index', array_filter(['category' => $catKey, 'q' => $search])) }}"
                        class="btn btn-sm rounded-pill px-3 {{ $selectedCategory === $catKey ? 'btn-sv-primary' : 'btn-sv-outline' }}"
                    >
                        <i class="bi {{ $catMeta['icon'] }} me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? $catMeta['ar'] : $catMeta['en'] }}
                    </a>
                @endforeach
            </div>

            {{-- Services Grid --}}
            @if ($services->isEmpty())
                <div class="ma-card p-5 text-center">
                    <div class="sv-brand-emblem mx-auto mb-3" style="width: 56px; height: 56px;">
                        <i class="bi bi-briefcase fs-4" aria-hidden="true"></i>
                    </div>
                    <h3 class="h5 fw-bold mb-2">
                        {{ $locale === 'ar' ? 'لا توجد خدمات متاحة في هذا القسم حالياً' : 'No published services found yet' }}
                    </h3>
                    <p class="text-muted small mb-3">
                        {{ $locale === 'ar'
                            ? 'جرب اختيار تصنيف آخر أو تواصل معنا مباشرة لطلب مشروع مخصص.'
                            : 'Try another category filter or contact us directly for a custom project quote.' }}
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        @if ($selectedCategory !== '' || $search !== '')
                            <a href="{{ route('services.index') }}" class="btn btn-sv-outline btn-sm px-3">
                                {{ $locale === 'ar' ? 'عرض جميع الخدمات' : 'Reset Filters' }}
                            </a>
                        @endif
                        @if ($customQuoteWhatsApp)
                            <a href="{{ $customQuoteWhatsApp }}" target="_blank" rel="noopener noreferrer" class="btn btn-sv-primary btn-sm px-3">
                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ __('messages.request_custom_project') }}
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($services as $service)
                        @php
                            $cover = $service->coverUrl();
                            $usd = $service->approxUsdPrice();
                            $provider = $service->provider;
                        @endphp
                        <div class="col-md-6 col-lg-4">
                            <article class="ma-card h-100 d-flex flex-column overflow-hidden">
                                {{-- Cover or Styled Category Banner --}}
                                @if ($cover)
                                    <div class="ratio ratio-16x9 bg-dark">
                                        <img
                                            src="{{ $cover }}"
                                            alt="{{ $service->localizedTitle($locale) }}"
                                            class="w-100 h-100 object-fit-cover"
                                            loading="lazy"
                                        >
                                    </div>
                                @else
                                    <div class="p-4 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0f0f0f 0%, #7f1d1d 100%); min-height: 120px;">
                                        <div class="sv-brand-emblem" style="width: 48px; height: 48px;">
                                            <i class="bi {{ $service->categoryIcon() }} fs-4" aria-hidden="true"></i>
                                        </div>
                                        <span class="badge bg-crimson rounded-pill px-3 py-2">
                                            {{ $service->categoryLabel($locale) }}
                                        </span>
                                    </div>
                                @endif

                                <div class="p-4 d-flex flex-column flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <span class="badge bg-crimson">
                                            <i class="bi {{ $service->categoryIcon() }} me-1" aria-hidden="true"></i>{{ $service->categoryLabel($locale) }}
                                        </span>
                                        <span class="badge bg-black-badge">
                                            <i class="bi bi-person-badge me-1" aria-hidden="true"></i>{{ $provider?->name ?? 'Mash Team' }}
                                            @if ($provider)
                                                · {{ $provider->role->label() }}
                                            @endif
                                        </span>
                                    </div>

                                    <h3 class="h5 fw-bold mb-2">
                                        <a href="{{ route('services.show', $service) }}" class="text-decoration-none" style="color: var(--ma-text);">
                                            {{ $service->localizedTitle($locale) }}
                                        </a>
                                    </h3>

                                    <p class="small text-muted mb-3 flex-grow-1">
                                        {{ \Illuminate\Support\Str::limit($service->localizedDescription($locale), 130) }}
                                    </p>

                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top mb-3">
                                        <div>
                                            <div class="fw-bold fs-6 text-crimson">{{ $service->formattedPrice($locale) }}</div>
                                            @if ($usd)
                                                <div class="text-muted" style="font-size: 0.75rem;">≈ ${{ $usd }} USD</div>
                                            @endif
                                        </div>
                                        <div class="text-end small text-muted">
                                            <i class="bi bi-clock me-1" aria-hidden="true"></i>{{ __('messages.delivery_in_days', ['days' => $service->delivery_days]) }}
                                        </div>
                                    </div>

                                    <a href="{{ route('services.show', $service) }}" class="btn btn-sv-primary w-100">
                                        {{ __('messages.view_details_order') }}
                                        <i class="bi bi-arrow-{{ $isRtl ? 'left' : 'right' }} ms-1" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>

                @if ($services->hasPages())
                    <div class="mt-4 d-flex justify-content-center">
                        {{ $services->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
