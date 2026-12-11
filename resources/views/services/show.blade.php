@extends('layouts.services')

@php
    $locale = $currentLocale ?? app()->getLocale();
    $cover = $service->coverUrl();
    $deliverables = $service->localizedDeliverables($locale);
    $usd = $service->approxUsdPrice();
    $isQuote = $service->isCustomQuote();
    $provider = $service->provider;
    $defaultMethod = old('payment_method', $paymentOptions['default_method'] ?? 'instapay');
    $client = auth()->user();
@endphp

@section('title', $service->localizedTitle($locale))

@section('content')
    <section class="py-4 py-lg-5">
        <div class="container">
            {{-- Breadcrumb --}}
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('services.index') }}" class="text-decoration-none text-crimson fw-semibold">
                            <i class="bi bi-briefcase me-1" aria-hidden="true"></i>{{ __('messages.services_hub') }}
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('services.index', ['category' => $service->category]) }}" class="text-decoration-none text-muted">
                            {{ $service->categoryLabel($locale) }}
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $service->localizedTitle($locale) }}</li>
                </ol>
            </nav>

            @if (! $service->is_published)
                <div class="alert alert-warning small mb-4">
                    <i class="bi bi-eye-slash me-1" aria-hidden="true"></i>
                    {{ $locale === 'ar' ? 'هذه الخدمة غير منشورة حالياً (معاينة للموظفين فقط).' : 'This service is currently unpublished (Staff Preview Mode).' }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger small mb-4">
                    <div class="fw-semibold mb-1">{{ $locale === 'ar' ? 'يرجى مراجعة الأخطاء التالية:' : 'Please fix the following errors:' }}</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-4">
                {{-- Left Column: Service Scope, Deliverables & Provider --}}
                <div class="col-lg-6">
                    <div class="ma-card overflow-hidden mb-4">
                        @if ($cover)
                            <div class="ratio ratio-16x9 bg-dark">
                                <img
                                    src="{{ $cover }}"
                                    alt="{{ $service->localizedTitle($locale) }}"
                                    class="w-100 h-100 object-fit-cover"
                                >
                            </div>
                        @else
                            <div class="p-4 p-md-5 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0f0f0f 0%, #7f1d1d 100%);">
                                <div class="sv-brand-emblem" style="width: 60px; height: 60px;">
                                    <i class="bi {{ $service->categoryIcon() }} fs-3" aria-hidden="true"></i>
                                </div>
                                <span class="badge bg-crimson rounded-pill px-3 py-2 fs-6">
                                    {{ $service->categoryLabel($locale) }}
                                </span>
                            </div>
                        @endif

                        <div class="p-4">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                <span class="badge bg-crimson">
                                    <i class="bi {{ $service->categoryIcon() }} me-1" aria-hidden="true"></i>{{ $service->categoryLabel($locale) }}
                                </span>
                                <span class="badge bg-black-badge">
                                    <i class="bi bi-clock me-1" aria-hidden="true"></i>{{ __('messages.delivery_in_days', ['days' => $service->delivery_days]) }}
                                </span>
                                @if ($provider)
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-person-check me-1" aria-hidden="true"></i>{{ $provider->name }} ({{ $provider->role->label() }})
                                    </span>
                                @endif
                            </div>

                            <h1 class="h3 fw-bold mb-3">{{ $service->localizedTitle($locale) }}</h1>

                            <div class="p-3 rounded-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: var(--ma-surface-subtle); border: 1px solid var(--ma-border);">
                                <div>
                                    <div class="small text-muted">{{ $locale === 'ar' ? 'السعر' : 'Service Price' }}</div>
                                    <div class="h4 fw-bold text-crimson mb-0">{{ $service->formattedPrice($locale) }}</div>
                                </div>
                                @if ($usd)
                                    <span class="badge bg-black-badge px-3 py-2">≈ ${{ $usd }} USD</span>
                                @endif
                            </div>

                            <h2 class="h6 fw-bold text-uppercase text-crimson mb-2">
                                <i class="bi bi-file-text me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'تفاصيل ونطاق الخدمة' : 'Scope & Description' }}
                            </h2>
                            <p class="mb-4" style="white-space: pre-line;">{{ $service->localizedDescription($locale) }}</p>

                            @if (! empty($deliverables))
                                <h2 class="h6 fw-bold text-uppercase text-crimson mb-2">
                                    <i class="bi bi-check2-square me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'ما ستستلمه (Deliverables)' : 'Deliverables Checklist' }}
                                </h2>
                                <ul class="list-group list-group-flush border rounded-3 overflow-hidden">
                                    @foreach ($deliverables as $item)
                                        <li class="list-group-item d-flex align-items-start gap-2 small bg-transparent">
                                            <i class="bi bi-check-circle-fill text-crimson mt-1 flex-shrink-0" aria-hidden="true"></i>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right Column: Project Brief + Unified Checkout --}}
                <div class="col-lg-6">
                    <div class="ma-card p-4">
                        <h2 class="h4 fw-bold mb-1">
                            <i class="bi bi-rocket-takeoff text-crimson me-2" aria-hidden="true"></i>
                            {{ $isQuote
                                ? ($locale === 'ar' ? 'اطلب عرض سعر مخصص' : 'Request Custom Quote')
                                : ($locale === 'ar' ? 'اطلب الخدمة الآن' : 'Submit Project Brief & Checkout') }}
                        </h2>
                        <p class="small text-muted mb-4">
                            {{ $isQuote
                                ? ($locale === 'ar' ? 'اشرح تفاصيل مشروعك وسيتواصل معك مقدم الخدمة بالعرض والتكلفة المناسبة.' : 'Describe your project requirements and the service specialist will review and respond with a tailored quote.')
                                : ($locale === 'ar' ? 'املأ تفاصيل مشروعك، حوّل المبلغ باستخدام إحدى طرق الدفع بالأسفل، وارفع صورة إيصال التحويل.' : 'Fill in your project brief, complete payment via one of the provider’s methods below, and upload your transfer screenshot.') }}
                        </p>

                        @guest
                            <div class="border rounded-4 p-4 text-center" style="background-color: var(--ma-surface-subtle);">
                                <i class="bi bi-person-lock fs-1 text-crimson d-block mb-2" aria-hidden="true"></i>
                                <h3 class="h6 fw-bold mb-2">
                                    {{ $locale === 'ar' ? 'سجّل الدخول لطلب الخدمة ومتابعة حالة مشروعك' : 'Sign in to place your order & track progress' }}
                                </h3>
                                <p class="small text-muted mb-3">
                                    {{ $locale === 'ar' ? 'يمكنك استخدام نفس حسابك في أكاديمية ماش لطلب الخدمات.' : 'Use your unified Mash Academy account — one login for both Courses and Services.' }}
                                </p>
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="{{ route('login') }}" class="btn btn-sv-primary px-4">{{ __('messages.sign_in') }}</a>
                                    <a href="{{ route('register') }}" class="btn btn-sv-outline px-4">{{ __('messages.student_sign_up') }}</a>
                                </div>
                            </div>
                        @else
                            <form
                                method="POST"
                                action="{{ route('services.order.store', $service) }}"
                                enctype="multipart/form-data"
                                class="ma-form"
                                data-promo-check-url="{{ route('services.promo-check', $service) }}"
                            >
                                @csrf

                                @if (! $isQuote)
                                    <input type="hidden" name="payment_method" id="selected-payment-method-input" value="{{ $defaultMethod }}">
                                @endif

                                {{-- Auto-filled Client Identity --}}
                                <div class="row g-2 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">{{ $locale === 'ar' ? 'الاسم' : 'Your Name' }}</label>
                                        <input type="text" class="form-control form-control-sm" value="{{ $client->name }}" readonly>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">{{ $locale === 'ar' ? 'البريد الإلكتروني' : 'Email' }}</label>
                                        <input type="email" class="form-control form-control-sm" value="{{ $client->email }}" readonly>
                                    </div>
                                </div>

                                {{-- Project Brief Inputs --}}
                                <div class="mb-3">
                                    <label for="project_details" class="form-label small fw-semibold">
                                        {{ $locale === 'ar' ? 'تفاصيل المشروع المطلوب' : 'Project Details & Requirements' }} <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        id="project_details"
                                        name="project_details"
                                        rows="4"
                                        class="form-control @error('project_details') is-invalid @enderror"
                                        required
                                        minlength="10"
                                        placeholder="{{ $locale === 'ar' ? 'اكتب وصفاً واضحاً للمطلوب، الصفحات أو المزايا الأساسية، وأي ملاحظات مهمة...' : 'Describe your project goals, features, pages, and any key technical requirements...' }}"
                                    >{{ old('project_details') }}</textarea>
                                    @error('project_details')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-7">
                                        <label for="reference_links" class="form-label small fw-semibold">
                                            {{ $locale === 'ar' ? 'روابط مرجعية / نماذج (اختياري)' : 'Reference Links (Optional)' }}
                                        </label>
                                        <input
                                            type="text"
                                            id="reference_links"
                                            name="reference_links"
                                            value="{{ old('reference_links') }}"
                                            class="form-control form-control-sm @error('reference_links') is-invalid @enderror"
                                            placeholder="https://figma.com/... or https://example.com"
                                        >
                                    </div>
                                    <div class="col-sm-5">
                                        <label for="deadline_date" class="form-label small fw-semibold">
                                            {{ $locale === 'ar' ? 'الموعد المفضل (اختياري)' : 'Preferred Deadline' }}
                                        </label>
                                        <input
                                            type="date"
                                            id="deadline_date"
                                            name="deadline_date"
                                            value="{{ old('deadline_date') }}"
                                            min="{{ now()->format('Y-m-d') }}"
                                            class="form-control form-control-sm @error('deadline_date') is-invalid @enderror"
                                        >
                                    </div>
                                </div>

                                @if (! $isQuote)
                                    {{-- Promo Code Input (Scoped to Service Owner) --}}
                                    <div class="mb-3">
                                        <label for="promo_code" class="form-label small fw-semibold">
                                            {{ $locale === 'ar' ? 'كود الخصم (اختياري)' : 'Promo Code (Optional)' }}
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input
                                                type="text"
                                                id="promo_code"
                                                name="promo_code"
                                                value="{{ old('promo_code') }}"
                                                class="form-control text-uppercase @error('promo_code') is-invalid @enderror"
                                                placeholder="PROMO2026"
                                            >
                                            <button type="button" id="apply-promo-btn" class="btn btn-ma-dark">
                                                {{ $locale === 'ar' ? 'تطبيق الكود' : 'Apply Code' }}
                                            </button>
                                        </div>
                                        <div id="promo-feedback" class="small mt-1 d-none"></div>
                                        @error('promo_code')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Price Summary --}}
                                    <div class="border rounded-3 p-3 mb-4 small" style="background-color: var(--ma-surface-subtle);">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">{{ $locale === 'ar' ? 'سعر الخدمة' : 'Original Price' }}</span>
                                            <span id="summary-original-price" class="fw-semibold">{{ number_format((float) $service->price_egp, 2) }} EGP</span>
                                        </div>
                                        <div id="summary-discount-row" class="d-flex justify-content-between text-success mb-1 d-none">
                                            <span>{{ $locale === 'ar' ? 'الخصم' : 'Discount' }} <span id="summary-promo-badge" class="badge bg-success-subtle text-success"></span></span>
                                            <span id="summary-discount-amount" class="fw-semibold">-0.00 EGP</span>
                                        </div>
                                        <div class="d-flex justify-content-between pt-2 border-top fs-6 fw-bold">
                                            <span>{{ $locale === 'ar' ? 'الإجمالي المطلوب تحويله' : 'Final Amount to Transfer' }}</span>
                                            <span id="summary-final-price" class="text-crimson">{{ number_format((float) $service->price_egp, 2) }} EGP</span>
                                        </div>
                                    </div>

                                    {{-- Unified Inside Egypt & Outside Egypt Payment Methods --}}
                                    <div class="mb-3">
                                        @include('partials.checkout-payment-methods', [
                                            'paymentOptions' => $paymentOptions,
                                            'selectedMethod' => $defaultMethod,
                                        ])
                                    </div>
                                @else
                                    <div class="border rounded-3 p-3 mb-3 small" style="background-color: var(--ma-surface-subtle); border-inline-start: 4px solid #dc2626 !important;">
                                        <div class="fw-semibold mb-1 text-crimson">
                                            <i class="bi bi-chat-square-quote me-1" aria-hidden="true"></i>
                                            {{ $locale === 'ar' ? 'خدمة بعرض سعر مخصص (بدون دفع مقدم الآن)' : 'Custom Quote Request — No Upfront Payment Required' }}
                                        </div>
                                        <p class="text-muted mb-0">
                                            {{ $locale === 'ar'
                                                ? 'أرسل تفاصيل مشروعك ورقم الواتساب/الهاتف للتواصل معك بتفاصيل السعر ومدة التنفيذ.'
                                                : 'Submit your project brief and phone/WhatsApp number. The provider will review and follow up with your tailored quote.' }}
                                        </p>
                                    </div>
                                @endif

                                {{-- Sender Contact / Phone --}}
                                <div class="mb-3">
                                    <label for="phone" id="checkout-sender-label" class="form-label small fw-semibold">
                                        {{ $isQuote
                                            ? ($locale === 'ar' ? 'رقم الهاتف / الواتساب للتواصل' : 'Your Phone / WhatsApp Number')
                                            : ($locale === 'ar' ? 'رقم الهاتف أو حساب التحويل' : 'Sender Phone Number / Payment Handle') }}
                                        <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="phone"
                                        name="phone"
                                        value="{{ old('phone', $client->phone) }}"
                                        class="form-control @error('phone') is-invalid @enderror"
                                        required
                                        placeholder="+20 100 123 4567"
                                    >
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Transfer Screenshot Upload --}}
                                <div class="mb-4">
                                    <label for="screenshot" class="form-label small fw-semibold">
                                        {{ $isQuote
                                            ? ($locale === 'ar' ? 'مرفق توضيحي / صورة (اختياري)' : 'Optional Reference Image (Optional)')
                                            : ($locale === 'ar' ? 'صورة إيصال التحويل (Transfer Screenshot)' : 'Transfer Screenshot') }}
                                        @if (! $isQuote)
                                            <span class="text-danger">*</span>
                                        @endif
                                    </label>
                                    <input
                                        type="file"
                                        id="screenshot"
                                        name="screenshot"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        class="form-control @error('screenshot') is-invalid @enderror"
                                        @if (! $isQuote) required @endif
                                    >
                                    <div class="form-text small">JPG, PNG, or WEBP — max 5 MB.</div>
                                    @error('screenshot')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-sv-primary btn-lg w-100">
                                    <i class="bi bi-send-check me-2" aria-hidden="true"></i>
                                    {{ $isQuote
                                        ? ($locale === 'ar' ? 'إرسال طلب عرض السعر' : 'Submit Custom Quote Request')
                                        : ($locale === 'ar' ? 'تأكيد الطلب وإرسال إيصال الدفع' : 'Confirm Order & Submit Payment Proof') }}
                                </button>
                            </form>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
