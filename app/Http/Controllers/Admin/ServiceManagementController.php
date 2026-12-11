<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademySetting;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceManagementController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $notifications
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Service::query()
            ->with('provider')
            ->withCount('orders')
            ->latest();

        if (! $user->isSuperAdmin()) {
            $query->where('user_id', $user->id);
        }

        $services = $query->paginate(12)->withQueryString();

        $pendingOrdersCount = ServiceOrder::query()
            ->where('status', ServiceOrder::STATUS_PENDING_VERIFICATION)
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('provider_id', $user->id))
            ->count();

        return view('admin.services.index', [
            'services' => $services,
            'pendingOrdersCount' => $pendingOrdersCount,
            'canManageBranding' => $user->isSuperAdmin(),
            'settings' => AcademySetting::allSettings(),
            'servicesLogoUrl' => AcademySetting::servicesLogoUrl(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.services.form', [
            'service' => new Service(['pricing_mode' => Service::PRICING_FIXED, 'delivery_days' => 7, 'is_published' => true]),
            'categories' => Service::CATEGORIES,
            'staff' => $request->user(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateService($request);

        $service = new Service();
        $service->user_id = $user->id;
        $this->fillService($service, $request, $validated);
        $service->save();

        ActivityLogger::log(
            action: 'service.created',
            subject: $service,
            meta: ['title_en' => $service->title_en, 'category' => $service->category, 'pricing_mode' => $service->pricing_mode],
            actor: $user,
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.services.index')
            ->with('status', "Service \"{$service->title_en}\" created successfully.");
    }

    public function edit(Request $request, Service $service): View
    {
        $this->authorizeServiceOwnership($request->user(), $service);

        return view('admin.services.form', [
            'service' => $service,
            'categories' => Service::CATEGORIES,
            'staff' => $request->user(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeServiceOwnership($user, $service);

        $validated = $this->validateService($request);
        $this->fillService($service, $request, $validated);
        $service->save();

        ActivityLogger::log(
            action: 'service.updated',
            subject: $service,
            meta: ['title_en' => $service->title_en, 'is_published' => $service->is_published],
            actor: $user,
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.services.index')
            ->with('status', "Service \"{$service->title_en}\" updated successfully.");
    }

    public function togglePublish(Request $request, Service $service): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeServiceOwnership($user, $service);

        $service->is_published = ! $service->is_published;
        $service->save();

        return redirect()
            ->route('admin.services.index')
            ->with('status', $service->is_published ? 'Service published.' : 'Service unpublished.');
    }

    public function destroy(Request $request, Service $service): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeServiceOwnership($user, $service);

        $title = $service->title_en;
        $service->delete();

        ActivityLogger::log(
            action: 'service.deleted',
            meta: ['title_en' => $title],
            actor: $user,
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.services.index')
            ->with('status', "Service \"{$title}\" deleted.");
    }

    /**
     * Super Admin 1 & Super Admin 2 Exclusive: Services Brand Name & Logo.
     */
    public function updateBranding(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Only Super Admins can customize the Services Brand Name & Logo.');

        $validated = $request->validate([
            'services_brand_name_en' => ['required', 'string', 'max:120'],
            'services_brand_name_ar' => ['nullable', 'string', 'max:120'],
            'services_usd_rate' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'services_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
        ]);

        // Guard SVG uploads against active script content
        if ($request->hasFile('services_logo')) {
            $file = $request->file('services_logo');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $mime = strtolower((string) $file->getMimeType());
            if ($ext === 'svg' || str_contains($mime, 'svg')) {
                $contents = (string) file_get_contents($file->getRealPath());
                if (! preg_match('/<svg\b/i', $contents) || preg_match('/<\s*script\b|on[a-z]+\s*=|javascript:|<\s*foreignObject\b/i', $contents)) {
                    return back()->withErrors(['services_logo' => 'Uploaded SVG must be a static safe SVG without scripts.']);
                }
            }
        }

        $updates = [
            'services_brand_name_en' => trim((string) $validated['services_brand_name_en']),
            'services_brand_name_ar' => $this->nullableTrim($validated['services_brand_name_ar'] ?? null),
            'services_usd_rate' => (string) ($validated['services_usd_rate'] ?? 50),
        ];

        if ($request->hasFile('services_logo')) {
            $old = AcademySetting::getValue('services_logo_path');
            $updates['services_logo_path'] = $request->file('services_logo')->store('branding/services', 'public');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
        }

        AcademySetting::setMany($updates);

        ActivityLogger::log(
            action: 'services.branding_updated',
            meta: ['brand_en' => $updates['services_brand_name_en']],
            actor: $request->user(),
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.services.index')
            ->with('status', 'Services Hub brand name and logo updated successfully.');
    }

    public function destroyBrandingLogo(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $old = AcademySetting::getValue('services_logo_path');
        if ($old && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        AcademySetting::setValue('services_logo_path', null);

        return redirect()
            ->route('admin.services.index')
            ->with('status', 'Services Hub logo removed.');
    }

    public function ordersIndex(Request $request): View
    {
        $user = $request->user();
        $statusFilter = trim((string) $request->query('status', ''));

        $orders = ServiceOrder::query()
            ->with(['service', 'client', 'provider'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('provider_id', $user->id))
            ->when(
                in_array($statusFilter, ServiceOrder::STATUSES, true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.services.orders', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function orderScreenshot(Request $request, ServiceOrder $serviceOrder): BinaryFileResponse
    {
        $this->authorizeOrderAccess($request->user(), $serviceOrder);
        abort_unless($serviceOrder->hasScreenshot(), 404);

        return response()->file(Storage::disk('local')->path($serviceOrder->screenshot_path), [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function approveOrder(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOrderAccess($user, $serviceOrder);

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $serviceOrder->status = ServiceOrder::STATUS_IN_PROGRESS;
        $serviceOrder->approved_at = now();
        if (isset($validated['admin_notes']) && trim((string) $validated['admin_notes']) !== '') {
            $serviceOrder->admin_notes = trim((string) $validated['admin_notes']);
        }
        $serviceOrder->save();

        ActivityLogger::log(
            action: 'service_order.approved',
            subject: $serviceOrder,
            meta: ['order_code' => $serviceOrder->order_code],
            actor: $user,
            ip: $request->ip()
        );

        $serviceOrder->load(['service', 'client']);
        $this->notifications->notifyServiceOrderStatusUpdated($serviceOrder);

        return redirect()
            ->route('admin.services.orders.index')
            ->with('status', "Order {$serviceOrder->order_code} approved and moved to In Progress! Client has been notified.");
    }

    public function rejectOrder(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOrderAccess($user, $serviceOrder);

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        DB::transaction(function () use ($serviceOrder, $validated): void {
            if ($serviceOrder->promo_code_id && ! $serviceOrder->isRejected()) {
                PromoCode::query()
                    ->where('id', $serviceOrder->promo_code_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            $serviceOrder->status = ServiceOrder::STATUS_REJECTED;
            $serviceOrder->admin_notes = trim((string) $validated['admin_notes']);
            $serviceOrder->save();
        });

        ActivityLogger::log(
            action: 'service_order.rejected',
            subject: $serviceOrder,
            meta: ['order_code' => $serviceOrder->order_code],
            actor: $user,
            ip: $request->ip()
        );

        $serviceOrder->load(['service', 'client']);
        $this->notifications->notifyServiceOrderStatusUpdated($serviceOrder);

        return redirect()
            ->route('admin.services.orders.index')
            ->with('status', "Order {$serviceOrder->order_code} rejected.");
    }

    public function updateOrderStatus(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOrderAccess($user, $serviceOrder);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                ServiceOrder::STATUS_PENDING_VERIFICATION,
                ServiceOrder::STATUS_IN_PROGRESS,
                ServiceOrder::STATUS_UNDER_REVIEW,
                ServiceOrder::STATUS_COMPLETED,
            ])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $serviceOrder->status = $validated['status'];
        if ($validated['status'] === ServiceOrder::STATUS_IN_PROGRESS && ! $serviceOrder->approved_at) {
            $serviceOrder->approved_at = now();
        }
        if ($validated['status'] === ServiceOrder::STATUS_COMPLETED) {
            $serviceOrder->completed_at = now();
        }
        if (array_key_exists('admin_notes', $validated)) {
            $serviceOrder->admin_notes = $this->nullableTrim($validated['admin_notes']);
        }
        $serviceOrder->save();

        ActivityLogger::log(
            action: 'service_order.status_updated',
            subject: $serviceOrder,
            meta: ['order_code' => $serviceOrder->order_code, 'status' => $serviceOrder->status],
            actor: $user,
            ip: $request->ip()
        );

        $serviceOrder->load(['service', 'client']);
        $this->notifications->notifyServiceOrderStatusUpdated($serviceOrder);

        return redirect()
            ->route('admin.services.orders.index')
            ->with('status', "Order {$serviceOrder->order_code} updated to {$serviceOrder->statusLabel('en')}.");
    }

    private function authorizeServiceOwnership(User $user, Service $service): void
    {
        if ($user->isSuperAdmin() || (int) $service->user_id === (int) $user->id) {
            return;
        }

        abort(403, 'You can only manage your own services.');
    }

    private function authorizeOrderAccess(User $user, ServiceOrder $order): void
    {
        if ($user->isSuperAdmin() || (int) $order->provider_id === (int) $user->id) {
            return;
        }

        abort(403, 'You can only manage orders for your own services.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request): array
    {
        $pricingMode = (string) $request->input('pricing_mode', Service::PRICING_FIXED);

        return $request->validate([
            'category' => ['required', Rule::in(array_keys(Service::CATEGORIES))],
            'title_en' => ['required', 'string', 'min:3', 'max:255'],
            'title_ar' => ['nullable', 'string', 'max:255'],
            'description_en' => ['required', 'string', 'min:10', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'deliverables_en' => ['nullable', 'string', 'max:3000'],
            'deliverables_ar' => ['nullable', 'string', 'max:3000'],
            'pricing_mode' => ['required', Rule::in(Service::PRICING_MODES)],
            'price_egp' => $pricingMode === Service::PRICING_QUOTE
                ? ['nullable', 'numeric', 'min:0', 'max:9999999.99']
                : ['required', 'numeric', 'gt:0', 'max:9999999.99'],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'is_published' => ['nullable', 'boolean'],
            'cover' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            // Per-service payment overrides
            'instapay_handle' => ['nullable', 'string', 'max:255'],
            'instapay_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'telda_username' => ['nullable', 'string', 'max:100'],
            'telda_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'wallet_number' => ['nullable', 'string', 'max:60'],
            'wallet_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'paypal_link' => ['nullable', 'string', 'max:255'],
            'paypal_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'binance_pay_id' => ['nullable', 'string', 'max:255'],
            'binance_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function fillService(Service $service, Request $request, array $validated): void
    {
        $service->category = $validated['category'];
        $service->title_en = trim((string) $validated['title_en']);
        $service->title_ar = $this->nullableTrim($validated['title_ar'] ?? null);
        $service->description_en = trim((string) $validated['description_en']);
        $service->description_ar = $this->nullableTrim($validated['description_ar'] ?? null);
        $service->pricing_mode = $validated['pricing_mode'];
        $service->price_egp = $validated['pricing_mode'] === Service::PRICING_QUOTE
            ? null
            : round((float) $validated['price_egp'], 2);
        $service->delivery_days = (int) $validated['delivery_days'];
        $service->is_published = $request->boolean('is_published', true);

        // Parse line-separated bilingual deliverables checklist
        $enLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['deliverables_en'] ?? '')) ?: [])));
        $arLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['deliverables_ar'] ?? '')) ?: [])));
        $maxLines = max(count($enLines), count($arLines));
        $deliverables = [];
        for ($i = 0; $i < $maxLines; $i++) {
            $deliverables[] = [
                'en' => $enLines[$i] ?? ($arLines[$i] ?? ''),
                'ar' => $arLines[$i] ?? ($enLines[$i] ?? ''),
            ];
        }
        $service->deliverables_json = $deliverables ?: null;

        // Per-service payment details
        $service->instapay_handle = $this->nullableTrim($validated['instapay_handle'] ?? null);
        $telda = $this->nullableTrim($validated['telda_username'] ?? null);
        $service->telda_username = $telda !== null ? (str_starts_with($telda, '@') ? $telda : '@'.$telda) : null;
        $service->wallet_number = $this->nullableTrim($validated['wallet_number'] ?? null);
        $service->paypal_link = $this->nullableTrim($validated['paypal_link'] ?? null);
        $service->binance_pay_id = $this->nullableTrim($validated['binance_pay_id'] ?? null);
        $service->whatsapp_number = $this->nullableTrim($validated['whatsapp_number'] ?? null);

        $fileMap = [
            'cover' => ['col' => 'icon_or_cover', 'dir' => 'services/covers'],
            'instapay_qr' => ['col' => 'instapay_qr_path', 'dir' => 'services/qr/instapay'],
            'telda_qr' => ['col' => 'telda_qr_path', 'dir' => 'services/qr/telda'],
            'wallet_qr' => ['col' => 'wallet_qr_path', 'dir' => 'services/qr/wallet'],
            'paypal_qr' => ['col' => 'paypal_qr_path', 'dir' => 'services/qr/paypal'],
            'binance_qr' => ['col' => 'binance_qr_path', 'dir' => 'services/qr/binance'],
        ];
        foreach ($fileMap as $input => $cfg) {
            if ($request->hasFile($input)) {
                $col = $cfg['col'];
                if ($service->{$col} && Storage::disk('public')->exists($service->{$col})) {
                    Storage::disk('public')->delete($service->{$col});
                }
                $service->{$col} = $request->file($input)->store($cfg['dir'], 'public');
            }
        }
    }

    private function nullableTrim(mixed $value): ?string
    {
        $clean = trim((string) ($value ?? ''));

        return $clean !== '' ? $clean : null;
    }
}
