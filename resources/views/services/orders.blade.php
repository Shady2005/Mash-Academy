@extends('layouts.services')

@php
    $locale = $currentLocale ?? app()->getLocale();
@endphp

@section('title', __('messages.my_service_orders'))

@section('content')
    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">
                        <i class="bi bi-bag-check text-crimson me-2" aria-hidden="true"></i>{{ __('messages.my_service_orders') }}
                    </h1>
                    <p class="text-muted small mb-0">
                        {{ $locale === 'ar' ? 'تابع حالة مشاريعك وخدماتك خطوة بخطوة حتى التسليم النهائي.' : 'Track every service order in real time from payment verification through final delivery.' }}
                    </p>
                </div>
                <a href="{{ route('services.index') }}" class="btn btn-sv-primary btn-sm px-3">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>{{ __('messages.explore_services') }}
                </a>
            </div>

            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($orders->isEmpty())
                <div class="ma-card p-5 text-center">
                    <div class="sv-brand-emblem mx-auto mb-3" style="width: 56px; height: 56px;">
                        <i class="bi bi-bag fs-4" aria-hidden="true"></i>
                    </div>
                    <h2 class="h5 fw-bold mb-2">
                        {{ $locale === 'ar' ? 'لم تقم بطلب أي خدمات بعد' : 'You have no service orders yet' }}
                    </h2>
                    <p class="text-muted small mb-3">
                        {{ $locale === 'ar' ? 'استكشف خدماتنا المتاحة وابدأ أول مشروع لك معنا.' : 'Explore our Freelance Services Hub and submit your first project brief.' }}
                    </p>
                    <a href="{{ route('services.index') }}" class="btn btn-sv-primary px-4">
                        {{ __('messages.explore_services') }}
                    </a>
                </div>
            @else
                <div class="d-flex flex-column gap-4">
                    @foreach ($orders as $order)
                        @php
                            $step = $order->pipelineStep();
                            $service = $order->service;
                            $provider = $order->provider;
                            $waPhone = $service?->whatsapp_number
                                ?: $provider?->outside_egypt_contact_phone
                                ?: \App\Models\AcademySetting::getValue('whatsapp_number')
                                ?: \App\Models\AcademySetting::getValue('contact_phone');
                            $waLink = \App\Support\WhatsAppHelper::buildUrl(
                                $waPhone,
                                $locale === 'ar'
                                    ? "مرحباً، أتابع طلب الخدمة رقم {$order->order_code} ({$service?->localizedTitle('ar')})."
                                    : "Hello, I'm following up on my service order {$order->order_code} ({$service?->localizedTitle('en')})."
                            );
                        @endphp

                        <article class="ma-card p-4">
                            {{-- Order Header --}}
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 border-bottom mb-3">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="badge bg-black-badge font-monospace">{{ $order->order_code }}</span>
                                        <span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel($locale) }}</span>
                                        <span class="badge bg-secondary-subtle text-body border">
                                            {{ $order->paymentMethodLabel($locale) }}
                                        </span>
                                    </div>
                                    <h2 class="h5 fw-bold mb-1">
                                        @if ($service)
                                            <a href="{{ route('services.show', $service) }}" class="text-decoration-none" style="color: var(--ma-text);">
                                                {{ $service->localizedTitle($locale) }}
                                            </a>
                                        @else
                                            {{ $locale === 'ar' ? 'خدمة مؤرشفة' : 'Archived Service' }}
                                        @endif
                                    </h2>
                                    <div class="small text-muted">
                                        <span><i class="bi bi-person-badge me-1" aria-hidden="true"></i>{{ $provider?->name ?? 'Mash Team' }}</span>
                                        <span class="mx-2">·</span>
                                        <span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $order->created_at?->format('M d, Y h:i A') }}</span>
                                        @if ($order->deadline_date)
                                            <span class="mx-2">·</span>
                                            <span><i class="bi bi-flag me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'الموعد المفضل:' : 'Target:' }} {{ $order->deadline_date->format('M d, Y') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="text-md-end">
                                    @if ($order->payment_method === \App\Models\ServiceOrder::METHOD_CUSTOM_QUOTE)
                                        <div class="fw-bold text-crimson">{{ $locale === 'ar' ? 'عرض سعر مخصص' : 'Custom Quote' }}</div>
                                    @else
                                        <div class="fw-bold fs-5 text-crimson">{{ number_format((float) $order->final_amount, 2) }} EGP</div>
                                        @if ((float) $order->discount_amount > 0)
                                            <div class="small text-success">
                                                {{ $order->promo_code_snapshot }} (-{{ number_format((float) $order->discount_amount, 2) }} EGP)
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            {{-- 4-Step Visual Progress Pipeline --}}
                            @if ($order->isRejected())
                                <div class="alert alert-danger small mb-3">
                                    <div class="fw-bold mb-1">
                                        <i class="bi bi-x-octagon-fill me-1" aria-hidden="true"></i>
                                        {{ $locale === 'ar' ? 'تم رفض الطلب' : 'Order Rejected' }}
                                    </div>
                                    @if ($order->admin_notes)
                                        <div>{{ $order->admin_notes }}</div>
                                    @endif
                                </div>
                            @else
                                @php
                                    $steps = [
                                        1 => ['icon' => 'bi-hourglass-split', 'en' => 'Pending Payment Verification', 'ar' => 'مراجعة الدفع'],
                                        2 => ['icon' => 'bi-gear-wide-connected', 'en' => 'In Progress', 'ar' => 'قيد التنفيذ'],
                                        3 => ['icon' => 'bi-search', 'en' => 'Under Review', 'ar' => 'قيد المراجعة النهائية'],
                                        4 => ['icon' => 'bi-check-circle-fill', 'en' => 'Completed', 'ar' => 'مكتمل'],
                                    ];
                                @endphp
                                <div class="sv-pipeline mb-3" aria-label="Order progress">
                                    @foreach ($steps as $idx => $meta)
                                        @php
                                            $cls = $idx < $step ? 'is-done' : ($idx === $step ? 'is-current' : '');
                                        @endphp
                                        <div class="sv-step {{ $cls }}">
                                            <div class="mb-1">
                                                <i class="bi {{ $idx < $step ? 'bi-check-circle-fill text-success' : $meta['icon'] }} fs-6" aria-hidden="true"></i>
                                            </div>
                                            <div>{{ $idx }}. {{ $locale === 'ar' ? $meta['ar'] : $meta['en'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Brief Details & Admin Notes --}}
                            <div class="p-3 rounded-3 small mb-3" style="background-color: var(--ma-surface-subtle);">
                                <div class="fw-semibold mb-1">{{ $locale === 'ar' ? 'تفاصيل المشروع:' : 'Project Brief:' }}</div>
                                <div style="white-space: pre-line;">{{ $order->project_details }}</div>
                                @if ($order->reference_links)
                                    <div class="mt-2 pt-2 border-top">
                                        <span class="fw-semibold">{{ $locale === 'ar' ? 'روابط مرجعية:' : 'Reference Links:' }}</span>
                                        <span class="text-muted">{{ $order->reference_links }}</span>
                                    </div>
                                @endif
                                @if (! $order->isRejected() && $order->admin_notes)
                                    <div class="mt-2 pt-2 border-top text-crimson">
                                        <span class="fw-semibold"><i class="bi bi-chat-left-text me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'ملاحظات مقدم الخدمة:' : 'Provider Update:' }}</span>
                                        <span>{{ $order->admin_notes }}</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Action Row --}}
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap gap-2">
                                    @if ($order->hasScreenshot())
                                        <button
                                            type="button"
                                            class="btn btn-sv-outline btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#clientProofModal-{{ $order->id }}"
                                        >
                                            <i class="bi bi-image me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'عرض إيصال الدفع' : 'View Payment Proof' }}
                                        </button>
                                    @endif
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    @if ($waLink)
                                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm">
                                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ __('messages.whatsapp_message') }}
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        class="btn btn-ma-dark btn-sm"
                                        onclick="document.getElementById('ma-support-chat-toggle')?.click();"
                                    >
                                        <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>{{ __('messages.support_chat') }}
                                    </button>
                                </div>
                            </div>
                        </article>

                        @if ($order->hasScreenshot())
                            <div class="modal fade" id="clientProofModal-{{ $order->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">{{ $order->order_code }} — {{ $locale === 'ar' ? 'إيصال التحويل' : 'Transfer Screenshot' }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body text-center bg-dark p-3">
                                            <img
                                                src="{{ route('services.orders.screenshot', $order) }}"
                                                alt="Payment proof for {{ $order->order_code }}"
                                                class="img-fluid rounded"
                                                style="max-height: 72vh;"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                @if ($orders->hasPages())
                    <div class="mt-4 d-flex justify-content-center">
                        {{ $orders->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
