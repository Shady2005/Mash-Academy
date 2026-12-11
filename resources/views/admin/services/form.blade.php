@extends('layouts.admin')

@php
    $locale = $currentLocale ?? app()->getLocale();
    $deliverablesEn = collect($service->deliverables_json ?? [])->map(fn ($item) => is_array($item) ? ($item['en'] ?? '') : (string) $item)->filter()->implode("\n");
    $deliverablesAr = collect($service->deliverables_json ?? [])->map(fn ($item) => is_array($item) ? ($item['ar'] ?? '') : (string) $item)->filter()->implode("\n");
    $currentPricingMode = old('pricing_mode', $service->pricing_mode ?? 'fixed');
@endphp

@section('body-class', 'ma-services-theme')
@section('title', $isEdit ? ($locale === 'ar' ? 'تعديل الخدمة' : 'Edit Service') : ($locale === 'ar' ? 'إنشاء خدمة جديدة' : 'Create Service'))
@section('page-title', $isEdit ? ($locale === 'ar' ? 'تعديل الخدمة' : 'Edit Service') : ($locale === 'ar' ? 'إنشاء خدمة جديدة' : 'Create Service'))

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.services.index') }}" class="btn btn-sv-outline btn-sm">
            <i class="bi bi-arrow-{{ $isRtl ? 'right' : 'left' }} me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'العودة إلى الخدمات' : 'Back to Services' }}
        </a>
    </div>

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.services.update', $service) : route('admin.services.store') }}"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="row g-4">
            {{-- Core Service Details --}}
            <div class="col-lg-7">
                <div class="ma-card p-4 h-100" style="border-top: 4px solid #dc2626;">
                    <h2 class="h6 fw-bold text-crimson mb-3">
                        <i class="bi bi-briefcase-fill me-2" aria-hidden="true"></i>{{ $locale === 'ar' ? 'بيانات الخدمة الأساسية' : 'Service Details & Scope' }}
                    </h2>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category" class="form-label small fw-semibold">
                                {{ $locale === 'ar' ? 'التصنيف' : 'Category' }} <span class="text-danger">*</span>
                            </label>
                            <select id="category" name="category" class="form-select form-select-sm @error('category') is-invalid @enderror" required>
                                @foreach ($categories as $catKey => $catMeta)
                                    <option value="{{ $catKey }}" @selected(old('category', $service->category) === $catKey)>
                                        {{ $catMeta['en'] }} — {{ $catMeta['ar'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="cover" class="form-label small fw-semibold">
                                {{ $locale === 'ar' ? 'صورة الغلاف (اختياري)' : 'Cover Image (Optional)' }}
                            </label>
                            <input type="file" id="cover" name="cover" accept=".png,.jpg,.jpeg,.webp" class="form-control form-control-sm @error('cover') is-invalid @enderror">
                            @if ($service->coverUrl())
                                <div class="mt-2">
                                    <img src="{{ $service->coverUrl() }}" alt="Current cover" class="rounded border" style="height: 54px; object-fit: cover;">
                                </div>
                            @endif
                            @error('cover') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="title_en" class="form-label small fw-semibold">Title (English) <span class="text-danger">*</span></label>
                            <input type="text" id="title_en" name="title_en" value="{{ old('title_en', $service->title_en) }}" class="form-control form-control-sm @error('title_en') is-invalid @enderror" required>
                            @error('title_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="title_ar" class="form-label small fw-semibold">العنوان (بالعربية)</label>
                            <input type="text" id="title_ar" name="title_ar" value="{{ old('title_ar', $service->title_ar) }}" class="form-control form-control-sm" dir="rtl">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description_en" class="form-label small fw-semibold">Description (English) <span class="text-danger">*</span></label>
                        <textarea id="description_en" name="description_en" rows="4" class="form-control form-control-sm @error('description_en') is-invalid @enderror" required>{{ old('description_en', $service->description_en) }}</textarea>
                        @error('description_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description_ar" class="form-label small fw-semibold">الوصف (بالعربية)</label>
                        <textarea id="description_ar" name="description_ar" rows="4" class="form-control form-control-sm" dir="rtl">{{ old('description_ar', $service->description_ar) }}</textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="deliverables_en" class="form-label small fw-semibold">Deliverables Checklist (EN — 1 per line)</label>
                            <textarea id="deliverables_en" name="deliverables_en" rows="4" class="form-control form-control-sm" placeholder="Responsive UI&#10;Admin Dashboard&#10;Deployment & Handover">{{ old('deliverables_en', $deliverablesEn) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="deliverables_ar" class="form-label small fw-semibold">المخرجات (بالعربية — سطر لكل عنصر)</label>
                            <textarea id="deliverables_ar" name="deliverables_ar" rows="4" class="form-control form-control-sm" dir="rtl" placeholder="تصميم متجاوب&#10;لوحة تحكم&#10;رفع ونشر المشروع">{{ old('deliverables_ar', $deliverablesAr) }}</textarea>
                        </div>
                    </div>

                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="pricing_mode" class="form-label small fw-semibold">Pricing Mode <span class="text-danger">*</span></label>
                            <select id="pricing_mode" name="pricing_mode" class="form-select form-select-sm" required>
                                <option value="fixed" @selected($currentPricingMode === 'fixed')>Fixed Price (سعر ثابت)</option>
                                <option value="from" @selected($currentPricingMode === 'from')>Starting From (يبدأ من)</option>
                                <option value="quote" @selected($currentPricingMode === 'quote')>Custom Quote (عرض سعر مخصص)</option>
                            </select>
                        </div>

                        <div class="col-md-4" id="service-price-wrapper">
                            <label for="price_egp" class="form-label small fw-semibold">Price (EGP)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                id="price_egp"
                                name="price_egp"
                                value="{{ old('price_egp', $service->price_egp) }}"
                                class="form-control form-control-sm @error('price_egp') is-invalid @enderror"
                                placeholder="e.g. 5000"
                            >
                            @error('price_egp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="delivery_days" class="form-label small fw-semibold">Delivery Days <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                min="1"
                                max="365"
                                id="delivery_days"
                                name="delivery_days"
                                value="{{ old('delivery_days', $service->delivery_days ?? 7) }}"
                                class="form-control form-control-sm @error('delivery_days') is-invalid @enderror"
                                required
                            >
                            @error('delivery_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input type="hidden" name="is_published" value="0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            id="is_published"
                            name="is_published"
                            value="1"
                            @checked((bool) old('is_published', $service->is_published ?? true))
                        >
                        <label class="form-check-label small fw-semibold" for="is_published">
                            {{ $locale === 'ar' ? 'نشر الخدمة على بوابة الخدمات العامة' : 'Publish this service on the public Services Hub' }}
                        </label>
                    </div>
                </div>
            </div>

            {{-- Provider / Per-Service Payment Details (Inside Egypt & Outside Egypt) --}}
            <div class="col-lg-5">
                <div class="ma-card p-4 h-100">
                    <h2 class="h6 fw-bold text-crimson mb-1">
                        <i class="bi bi-qr-code-scan me-2" aria-hidden="true"></i>{{ $locale === 'ar' ? 'بيانات الدفع و QR الخاصة بالخدمة' : 'Payment Details & QRs for This Service' }}
                    </h2>
                    <p class="small text-muted mb-3">
                        {{ $locale === 'ar'
                            ? 'اترك أي حقل فارغاً لاستخدام بيانات الدفع المحفوظة في ملفك الشخصي تلقائياً، أو أدخل بيانات مخصصة لهذه الخدمة.'
                            : 'Leave any field blank to inherit from your saved staff profile payment settings automatically, or override per service below.' }}
                    </p>

                    <div class="small fw-bold text-uppercase text-crimson mb-2">
                        <i class="bi bi-geo-alt-fill me-1" aria-hidden="true"></i>Inside Egypt (داخل مصر)
                    </div>

                    <div class="p-3 rounded-3 border mb-3" style="background-color: var(--ma-surface-subtle);">
                        <div class="mb-2">
                            <label for="instapay_handle" class="form-label small fw-semibold mb-1">InstaPay Handle / Link</label>
                            <input type="text" id="instapay_handle" name="instapay_handle" value="{{ old('instapay_handle', $service->instapay_handle) }}" class="form-control form-control-sm" placeholder="name@instapay">
                        </div>
                        <div>
                            <label for="instapay_qr" class="form-label small fw-semibold mb-1">InstaPay QR Image</label>
                            <input type="file" id="instapay_qr" name="instapay_qr" accept=".png,.jpg,.jpeg,.webp" class="form-control form-control-sm">
                            @if ($service->fileUrl($service->instapay_qr_path))
                                <img src="{{ $service->fileUrl($service->instapay_qr_path) }}" alt="InstaPay QR" class="mt-2 rounded border bg-white p-1" style="height: 54px;">
                            @endif
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-3" style="background-color: var(--ma-surface-subtle);">
                        <div class="mb-2">
                            <label for="telda_username" class="form-label small fw-semibold mb-1">Telda Username (تيلدا)</label>
                            <input type="text" id="telda_username" name="telda_username" value="{{ old('telda_username', $service->telda_username) }}" class="form-control form-control-sm" placeholder="@username">
                        </div>
                        <div>
                            <label for="telda_qr" class="form-label small fw-semibold mb-1">Telda QR Image (Optional)</label>
                            <input type="file" id="telda_qr" name="telda_qr" accept=".png,.jpg,.jpeg,.webp" class="form-control form-control-sm">
                            @if ($service->fileUrl($service->telda_qr_path))
                                <img src="{{ $service->fileUrl($service->telda_qr_path) }}" alt="Telda QR" class="mt-2 rounded border bg-white p-1" style="height: 54px;">
                            @endif
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-3" style="background-color: var(--ma-surface-subtle);">
                        <div class="mb-2">
                            <label for="wallet_number" class="form-label small fw-semibold mb-1">Vodafone / Etisalat / Orange Cash Number</label>
                            <input type="text" id="wallet_number" name="wallet_number" value="{{ old('wallet_number', $service->wallet_number) }}" class="form-control form-control-sm" placeholder="010 xxxx xxxx">
                        </div>
                        <div>
                            <label for="wallet_qr" class="form-label small fw-semibold mb-1">E-Wallet QR Image</label>
                            <input type="file" id="wallet_qr" name="wallet_qr" accept=".png,.jpg,.jpeg,.webp" class="form-control form-control-sm">
                            @if ($service->fileUrl($service->wallet_qr_path))
                                <img src="{{ $service->fileUrl($service->wallet_qr_path) }}" alt="Wallet QR" class="mt-2 rounded border bg-white p-1" style="height: 54px;">
                            @endif
                        </div>
                    </div>

                    <div class="small fw-bold text-uppercase text-crimson mb-2 mt-3">
                        <i class="bi bi-globe2 me-1" aria-hidden="true"></i>Outside Egypt (خارج مصر) & WhatsApp
                    </div>

                    <div class="p-3 rounded-3 border mb-3" style="background-color: var(--ma-surface-subtle);">
                        <div class="mb-2">
                            <label for="paypal_link" class="form-label small fw-semibold mb-1">PayPal.me Link / Email</label>
                            <input type="text" id="paypal_link" name="paypal_link" value="{{ old('paypal_link', $service->paypal_link) }}" class="form-control form-control-sm" placeholder="https://paypal.me/username">
                        </div>
                        <div>
                            <label for="paypal_qr" class="form-label small fw-semibold mb-1">PayPal QR Image</label>
                            <input type="file" id="paypal_qr" name="paypal_qr" accept=".png,.jpg,.jpeg,.webp" class="form-control form-control-sm">
                            @if ($service->fileUrl($service->paypal_qr_path))
                                <img src="{{ $service->fileUrl($service->paypal_qr_path) }}" alt="PayPal QR" class="mt-2 rounded border bg-white p-1" style="height: 54px;">
                            @endif
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-3" style="background-color: var(--ma-surface-subtle);">
                        <div class="mb-2">
                            <label for="binance_pay_id" class="form-label small fw-semibold mb-1">Binance Pay ID / USDT</label>
                            <input type="text" id="binance_pay_id" name="binance_pay_id" value="{{ old('binance_pay_id', $service->binance_pay_id) }}" class="form-control form-control-sm" placeholder="Binance Pay ID">
                        </div>
                        <div>
                            <label for="binance_qr" class="form-label small fw-semibold mb-1">Binance QR Image</label>
                            <input type="file" id="binance_qr" name="binance_qr" accept=".png,.jpg,.jpeg,.webp" class="form-control form-control-sm">
                            @if ($service->fileUrl($service->binance_qr_path))
                                <img src="{{ $service->fileUrl($service->binance_qr_path) }}" alt="Binance QR" class="mt-2 rounded border bg-white p-1" style="height: 54px;">
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="whatsapp_number" class="form-label small fw-semibold mb-1">
                            <i class="bi bi-whatsapp text-success me-1" aria-hidden="true"></i>WhatsApp Contact Number (for Bank Details & Order Follow-Up)
                        </label>
                        <input type="text" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', $service->whatsapp_number) }}" class="form-control form-control-sm" placeholder="+20 100 123 4567">
                    </div>

                    <button type="submit" class="btn btn-sv-primary w-100 mt-2">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                        {{ $isEdit ? ($locale === 'ar' ? 'حفظ التعديلات' : 'Update Service') : ($locale === 'ar' ? 'حفظ ونشر الخدمة' : 'Save Service') }}
                    </button>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
        <script>
            (() => {
                const modeSelect = document.getElementById('pricing_mode');
                const priceInput = document.getElementById('price_egp');
                const priceWrap = document.getElementById('service-price-wrapper');
                const syncPricing = () => {
                    if (!modeSelect || !priceInput || !priceWrap) return;
                    const isQuote = modeSelect.value === 'quote';
                    priceInput.required = !isQuote;
                    priceInput.disabled = isQuote;
                    priceWrap.classList.toggle('opacity-50', isQuote);
                };
                modeSelect?.addEventListener('change', syncPricing);
                syncPricing();
            })();
        </script>
    @endpush
@endsection
