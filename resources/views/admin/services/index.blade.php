@extends('layouts.admin')

@php
    $locale = $currentLocale ?? app()->getLocale();
    $servicesBrandName = \App\Models\AcademySetting::servicesBrandName($locale, $settings ?? null);
@endphp

@section('body-class', 'ma-services-theme')
@section('title', __('messages.services_hub'))
@section('page-title', __('messages.services_hub'))

@section('content')
    {{-- Top Header & Action Bar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-crimson px-3 py-1">
                    <i class="bi bi-briefcase-fill me-1" aria-hidden="true"></i>{{ $servicesBrandName }}
                </span>
                @if (! auth()->user()->isSuperAdmin())
                    <span class="badge bg-black-badge">
                        {{ $locale === 'ar' ? 'خدماتك الخاصة فقط' : 'My Services Only' }}
                    </span>
                @endif
            </div>
            <p class="small text-muted mb-0">
                {{ $locale === 'ar'
                    ? 'إدارة خدمات العمل الحر، تفاصيل الدفع الخاصة بك، وطلبات العملاء.'
                    : 'Create and manage your freelance services, configure your payment details, and process client orders.' }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('services.index') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sv-outline btn-sm px-3">
                <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'معاينة بوابة الخدمات' : 'View Public Hub' }}
            </a>
            <a href="{{ route('admin.services.orders.index') }}" class="btn btn-ma-dark btn-sm px-3 position-relative">
                <i class="bi bi-inbox-fill me-1" aria-hidden="true"></i>{{ __('messages.service_orders_inbox') }}
                @if ($pendingOrdersCount > 0)
                    <span class="badge bg-crimson ms-1">{{ $pendingOrdersCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.services.create') }}" class="btn btn-sv-primary btn-sm px-3">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'إضافة خدمة جديدة' : 'Create Service' }}
            </a>
        </div>
    </div>

    {{-- Super Admin 1 & Super Admin 2 Exclusive: Services Brand Name & Logo --}}
    @if ($canManageBranding)
        <div class="ma-card p-4 mb-4" style="border-top: 4px solid #dc2626;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-1">
                        <i class="bi bi-palette-fill text-crimson me-2" aria-hidden="true"></i>{{ __('messages.services_branding') }}
                        <span class="badge bg-black-badge ms-1" style="font-size: 0.68rem;">Super Admin Only</span>
                    </h2>
                    <p class="small text-muted mb-0">
                        {{ $locale === 'ar'
                            ? 'تخصيص اسم وشعار قسم الخدمات بشكل مستقل تماماً عن اسم وشعار الأكاديمية.'
                            : 'Customize the Freelance Services Hub brand name, logo, and approximate USD exchange rate independently from Academic Courses.' }}
                    </p>
                </div>
                @if ($servicesLogoUrl)
                    <form method="POST" action="{{ route('admin.services.branding.logo.destroy') }}" onsubmit="return confirm('Remove the custom Services Hub logo?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'حذف الشعار' : 'Remove Logo' }}
                        </button>
                    </form>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.services.branding.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="services_brand_name_en" class="form-label small fw-semibold">
                            {{ $locale === 'ar' ? 'اسم منصة الخدمات (إنجليزي)' : 'Services Brand Name (EN)' }} <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="services_brand_name_en"
                            name="services_brand_name_en"
                            value="{{ old('services_brand_name_en', $settings['services_brand_name_en'] ?? 'Mash Services') }}"
                            class="form-control form-control-sm @error('services_brand_name_en') is-invalid @enderror"
                            required
                        >
                        @error('services_brand_name_en')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="services_brand_name_ar" class="form-label small fw-semibold">
                            {{ $locale === 'ar' ? 'اسم منصة الخدمات (عربي)' : 'Services Brand Name (AR)' }}
                        </label>
                        <input
                            type="text"
                            id="services_brand_name_ar"
                            name="services_brand_name_ar"
                            value="{{ old('services_brand_name_ar', $settings['services_brand_name_ar'] ?? 'ماش للخدمات') }}"
                            class="form-control form-control-sm"
                            dir="rtl"
                        >
                    </div>

                    <div class="col-md-2">
                        <label for="services_usd_rate" class="form-label small fw-semibold">
                            {{ $locale === 'ar' ? 'سعر الدولار التقريبي' : 'Approx EGP/USD' }}
                        </label>
                        <input
                            type="number"
                            step="0.5"
                            min="1"
                            id="services_usd_rate"
                            name="services_usd_rate"
                            value="{{ old('services_usd_rate', $settings['services_usd_rate'] ?? '50') }}"
                            class="form-control form-control-sm"
                        >
                    </div>

                    <div class="col-md-2">
                        <label for="services_logo" class="form-label small fw-semibold">
                            {{ $locale === 'ar' ? 'شعار الخدمات (Logo)' : 'Services Logo' }}
                        </label>
                        <input
                            type="file"
                            id="services_logo"
                            name="services_logo"
                            accept=".png,.jpg,.jpeg,.svg,.webp"
                            class="form-control form-control-sm @error('services_logo') is-invalid @enderror"
                        >
                        @error('services_logo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 d-flex align-items-center gap-2">
                        @if ($servicesLogoUrl)
                            <img src="{{ $servicesLogoUrl }}" alt="Services Logo" class="rounded border p-1 bg-white" style="height: 36px; max-width: 60px; object-fit: contain;">
                        @endif
                        <button type="submit" class="btn btn-sv-primary btn-sm flex-grow-1">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'حفظ الهوية' : 'Save Branding' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

    {{-- Services Table --}}
    <div class="ma-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0">
                <i class="bi bi-grid-1x2-fill text-crimson me-2" aria-hidden="true"></i>
                {{ auth()->user()->isSuperAdmin()
                    ? ($locale === 'ar' ? 'جميع الخدمات المنشأة على المنصة' : 'All Platform Services')
                    : ($locale === 'ar' ? 'خدماتي' : 'My Services') }}
                <span class="badge bg-secondary ms-1">{{ $services->total() }}</span>
            </h2>
        </div>

        @if ($services->isEmpty())
            <div class="text-center py-5">
                <div class="sv-brand-emblem mx-auto mb-3" style="width: 52px; height: 52px;">
                    <i class="bi bi-briefcase fs-4" aria-hidden="true"></i>
                </div>
                <p class="text-muted small mb-3">
                    {{ $locale === 'ar' ? 'لا توجد خدمات مسجلة حتى الآن. أضف أول خدمة لك الآن.' : 'No services created yet. Launch your first freelance service below.' }}
                </p>
                <a href="{{ route('admin.services.create') }}" class="btn btn-sv-primary btn-sm px-4">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'إنشاء خدمة' : 'Create Service' }}
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr>
                            <th>{{ $locale === 'ar' ? 'الخدمة' : 'Service' }}</th>
                            <th>{{ $locale === 'ar' ? 'التصنيف' : 'Category' }}</th>
                            <th>{{ $locale === 'ar' ? 'مقدم الخدمة' : 'Provider' }}</th>
                            <th>{{ $locale === 'ar' ? 'السعر / التسليم' : 'Pricing & Delivery' }}</th>
                            <th>{{ $locale === 'ar' ? 'الطلبات' : 'Orders' }}</th>
                            <th>{{ $locale === 'ar' ? 'الحالة' : 'Status' }}</th>
                            <th class="text-end">{{ $locale === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($service->coverUrl())
                                            <img src="{{ $service->coverUrl() }}" alt="" class="rounded" style="width: 48px; height: 34px; object-fit: cover;">
                                        @else
                                            <div class="sv-brand-emblem" style="width: 36px; height: 36px;">
                                                <i class="bi {{ $service->categoryIcon() }}" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold">{{ $service->title_en }}</div>
                                            @if ($service->title_ar)
                                                <div class="text-muted" style="font-size: 0.78rem;">{{ $service->title_ar }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-crimson">{{ $service->categoryLabel($locale) }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $service->provider?->name ?? '—' }}</div>
                                    @if ($service->provider)
                                        <span class="badge bg-black-badge" style="font-size: 0.68rem;">{{ $service->provider->role->label() }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-crimson">{{ $service->formattedPrice($locale) }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ __('messages.delivery_in_days', ['days' => $service->delivery_days]) }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-body border">{{ $service->orders_count }}</span>
                                </td>
                                <td>
                                    @if ($service->is_published)
                                        <span class="badge bg-success">{{ $locale === 'ar' ? 'منشورة' : 'Published' }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $locale === 'ar' ? 'مسودة' : 'Draft' }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <a href="{{ route('services.show', $service) }}" target="_blank" class="btn btn-outline-secondary btn-sm" title="Preview">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </a>
                                        <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-sv-outline btn-sm" title="Edit">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.services.toggle-publish', $service) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-dark btn-sm" title="{{ $service->is_published ? 'Unpublish' : 'Publish' }}">
                                                <i class="bi {{ $service->is_published ? 'bi-eye-slash' : 'bi-globe2' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="d-inline" onsubmit="return confirm('Delete this service?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($services->hasPages())
                <div class="mt-3 d-flex justify-content-center">
                    {{ $services->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
