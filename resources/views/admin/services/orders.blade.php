@extends('layouts.admin')

@php
    $locale = $currentLocale ?? app()->getLocale();
@endphp

@section('body-class', 'ma-services-theme')
@section('title', __('messages.service_orders_inbox'))
@section('page-title', __('messages.service_orders_inbox'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-muted mb-0">
                {{ auth()->user()->isSuperAdmin()
                    ? ($locale === 'ar' ? 'مراجعة إيصالات الدفع، الموافقة على الطلبات، وتحديث تقدم جميع المشاريع.' : 'Review client transfer screenshots, approve or reject orders, and update delivery status across all services.')
                    : ($locale === 'ar' ? 'مراجعة وإدارة الطلبات الواردة لخدماتك الخاصة.' : 'Review incoming payment proofs, approve orders, and track delivery status for your own services.') }}
            </p>
        </div>
        <a href="{{ route('admin.services.index') }}" class="btn btn-sv-outline btn-sm px-3">
            <i class="bi bi-briefcase me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'إدارة الخدمات' : 'Manage Services' }}
        </a>
    </div>

    {{-- Status Filter Tabs --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.services.orders.index') }}" class="btn btn-sm rounded-pill px-3 {{ $statusFilter === '' ? 'btn-sv-primary' : 'btn-sv-outline' }}">
            {{ $locale === 'ar' ? 'الكل' : 'All Orders' }}
        </a>
        @foreach (\App\Models\ServiceOrder::STATUSES as $st)
            @php
                $dummy = new \App\Models\ServiceOrder(['status' => $st]);
            @endphp
            <a href="{{ route('admin.services.orders.index', ['status' => $st]) }}" class="btn btn-sm rounded-pill px-3 {{ $statusFilter === $st ? 'btn-sv-primary' : 'btn-sv-outline' }}">
                {{ $dummy->statusLabel($locale) }}
            </a>
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <div class="ma-card p-5 text-center">
            <div class="sv-brand-emblem mx-auto mb-3" style="width: 52px; height: 52px;">
                <i class="bi bi-inbox fs-4" aria-hidden="true"></i>
            </div>
            <h2 class="h6 fw-bold mb-1">{{ $locale === 'ar' ? 'لا توجد طلبات في هذا القسم حالياً' : 'No service orders found' }}</h2>
            <p class="small text-muted mb-0">{{ $locale === 'ar' ? 'ستظهر هنا أي طلبات جديدة فور إرسالها من العملاء.' : 'New orders submitted by clients will appear here automatically.' }}</p>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach ($orders as $order)
                @php
                    $waUrl = \App\Support\WhatsAppHelper::forServiceOrder($order, $locale);
                @endphp
                <div class="ma-card p-4" style="border-inline-start: 4px solid {{ $order->isPending() ? '#dc2626' : '#0f0f0f' }};">
                    <div class="row g-3 align-items-start">
                        <div class="col-lg-8">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge bg-black-badge font-monospace">{{ $order->order_code }}</span>
                                <span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel($locale) }}</span>
                                <span class="badge bg-secondary-subtle text-body border">
                                    <i class="bi bi-credit-card me-1" aria-hidden="true"></i>{{ $order->paymentMethodLabel($locale) }}
                                </span>
                                @if ($order->promo_code_snapshot)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        Promo: {{ $order->promo_code_snapshot }} (-{{ number_format((float) $order->discount_amount, 2) }} EGP)
                                    </span>
                                @endif
                            </div>

                            <h2 class="h6 fw-bold mb-1">
                                {{ $order->service?->localizedTitle($locale) ?? 'Archived Service' }}
                                <span class="text-crimson ms-2">
                                    {{ $order->payment_method === \App\Models\ServiceOrder::METHOD_CUSTOM_QUOTE ? 'Custom Quote' : number_format((float) $order->final_amount, 2).' EGP' }}
                                </span>
                            </h2>

                            <div class="small text-muted mb-2">
                                <strong>Client:</strong> {{ $order->client?->name ?? '—' }} ({{ $order->client?->email ?? '—' }})
                                <span class="mx-2">·</span>
                                <strong>Sender/Phone:</strong> {{ $order->sender_contact ?? $order->client?->phone ?? '—' }}
                                <span class="mx-2">·</span>
                                <strong>Provider:</strong> {{ $order->provider?->name ?? '—' }}
                                <span class="mx-2">·</span>
                                <span>{{ $order->created_at?->format('M d, Y h:i A') }}</span>
                            </div>

                            <div class="p-3 rounded-3 small" style="background-color: var(--ma-surface-subtle);">
                                <div class="fw-semibold mb-1">{{ $locale === 'ar' ? 'تفاصيل المشروع:' : 'Project Brief:' }}</div>
                                <div style="white-space: pre-line;">{{ $order->project_details }}</div>
                                @if ($order->reference_links)
                                    <div class="mt-2 pt-2 border-top"><strong>Links:</strong> {{ $order->reference_links }}</div>
                                @endif
                                @if ($order->deadline_date)
                                    <div class="mt-1"><strong>Preferred Deadline:</strong> {{ $order->deadline_date->format('M d, Y') }}</div>
                                @endif
                                @if ($order->admin_notes)
                                    <div class="mt-2 pt-2 border-top text-crimson"><strong>Notes:</strong> {{ $order->admin_notes }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="col-lg-4 d-flex flex-column gap-2">
                            {{-- Proof Preview & WhatsApp --}}
                            <div class="d-flex flex-wrap gap-2">
                                @if ($order->hasScreenshot())
                                    <button
                                        type="button"
                                        class="btn btn-sv-outline btn-sm flex-grow-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#adminProofModal-{{ $order->id }}"
                                    >
                                        <i class="bi bi-image me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'معاينة الإيصال' : 'Preview Screenshot' }}
                                    </button>
                                @endif

                                @if ($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm flex-grow-1">
                                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ __('messages.whatsapp_message') }}
                                    </a>
                                @endif
                            </div>

                            {{-- Pending Verification Actions: Approve or Reject --}}
                            @if ($order->isPending())
                                <form method="POST" action="{{ route('admin.services.orders.approve', $order) }}" class="border rounded-3 p-2">
                                    @csrf
                                    <input type="text" name="admin_notes" class="form-control form-control-sm mb-2" placeholder="{{ $locale === 'ar' ? 'ملاحظة للعميل (اختياري)...' : 'Optional note to client...' }}">
                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'موافقة وبدء التنفيذ' : 'Approve & Start Project' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.services.orders.reject', $order) }}" class="border rounded-3 p-2">
                                    @csrf
                                    <input type="text" name="admin_notes" class="form-control form-control-sm mb-2" required minlength="3" placeholder="{{ $locale === 'ar' ? 'سبب الرفض (مطلوب)...' : 'Rejection reason (required)...' }}">
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'رفض الطلب' : 'Reject Order' }}
                                    </button>
                                </form>
                            @else
                                {{-- Pipeline Status Progression --}}
                                <form method="POST" action="{{ route('admin.services.orders.status', $order) }}" class="border rounded-3 p-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="form-label small fw-semibold mb-1">{{ $locale === 'ar' ? 'تحديث مرحلة التنفيذ' : 'Update Order Progress' }}</label>
                                    <select name="status" class="form-select form-select-sm mb-2" required>
                                        <option value="pending_verification" @selected($order->status === 'pending_verification')>1. Pending Verification</option>
                                        <option value="in_progress" @selected($order->status === 'in_progress')>2. In Progress</option>
                                        <option value="under_review" @selected($order->status === 'under_review')>3. Under Review</option>
                                        <option value="completed" @selected($order->status === 'completed')>4. Completed</option>
                                    </select>
                                    <input type="text" name="admin_notes" value="{{ $order->admin_notes }}" class="form-control form-control-sm mb-2" placeholder="{{ $locale === 'ar' ? 'تحديث / رابط تسليم للعميل...' : 'Progress note or deliverable link...' }}">
                                    <button type="submit" class="btn btn-sv-primary btn-sm w-100">
                                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>{{ $locale === 'ar' ? 'تحديث الحالة' : 'Save Progress' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($order->hasScreenshot())
                    <div class="modal fade" id="adminProofModal-{{ $order->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">{{ $order->order_code }} — {{ $order->client?->name }} ({{ $order->paymentMethodLabel($locale) }})</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-center bg-dark p-3">
                                    <img
                                        src="{{ route('admin.services.orders.screenshot', $order) }}"
                                        alt="Payment proof for {{ $order->order_code }}"
                                        class="img-fluid rounded"
                                        style="max-height: 75vh;"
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
@endsection
