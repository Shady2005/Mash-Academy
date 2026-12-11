<?php

namespace App\Http\Controllers;

use App\Models\AcademySetting;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use App\Services\PromoCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServicesPortalController extends Controller
{
    public function __construct(
        private readonly PromoCodeService $promoCodeService,
        private readonly NotificationDispatcher $notifications
    ) {}

    public function index(Request $request): View
    {
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $services = Service::query()
            ->published()
            ->with('provider')
            ->when(
                $category !== '' && array_key_exists($category, Service::CATEGORIES),
                fn ($q) => $q->where('category', $category)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title_en', 'like', "%{$search}%")
                        ->orWhere('title_ar', 'like', "%{$search}%")
                        ->orWhere('description_en', 'like', "%{$search}%")
                        ->orWhere('description_ar', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('services.index', [
            'services' => $services,
            'categories' => Service::CATEGORIES,
            'selectedCategory' => $category,
            'search' => $search,
            'customQuoteWhatsApp' => \App\Support\WhatsAppHelper::buildUrl(
                AcademySetting::getValue('whatsapp_number') ?: AcademySetting::getValue('contact_phone'),
                app()->getLocale() === 'ar'
                    ? 'مرحباً، أرغب في طلب مشروع مخصص عبر منصة الخدمات.'
                    : 'Hello, I would like to request a custom project via the Services Hub.'
            ),
        ]);
    }

    public function show(Request $request, Service $service): View
    {
        abort_unless($service->is_published || ($request->user()?->isStaff()), 404);

        $service->load('provider');
        $paymentOptions = $service->resolvePaymentMethods(app()->getLocale());

        return view('services.show', [
            'service' => $service,
            'paymentOptions' => $paymentOptions,
        ]);
    }

    public function checkPromo(Request $request, Service $service): JsonResponse
    {
        abort_unless($service->is_published, 404);

        if ($service->isCustomQuote()) {
            return response()->json([
                'valid' => false,
                'message' => 'Promo codes apply to priced services (not Custom Quote requests).',
                'original_price' => 0,
                'discount_amount' => 0,
                'final_price' => 0,
                'currency' => 'EGP',
            ], 422);
        }

        $rawCode = (string) $request->input('code', '');
        $result = $this->promoCodeService->evaluateForService($rawCode, $service);

        if (! $result['valid']) {
            return response()->json([
                'valid' => false,
                'message' => $result['error'],
                'original_price' => $result['original_price'],
                'discount_amount' => 0,
                'final_price' => $result['original_price'],
                'currency' => $result['currency'],
            ], 422);
        }

        /** @var PromoCode $promo */
        $promo = $result['promo'];

        return response()->json([
            'valid' => true,
            'code' => $promo->code,
            'discount_label' => $promo->formattedDiscount(),
            'original_price' => $result['original_price'],
            'discount_amount' => $result['discount_amount'],
            'final_price' => $result['final_price'],
            'currency' => $result['currency'],
            'message' => "Promo code {$promo->code} applied ({$promo->formattedDiscount()} off).",
        ]);
    }

    public function storeOrder(Request $request, Service $service): RedirectResponse
    {
        abort_unless($service->is_published, 404);

        $client = $request->user();
        $isQuote = $service->isCustomQuote();

        $paymentMethod = $isQuote
            ? ServiceOrder::METHOD_CUSTOM_QUOTE
            : (string) $request->input('payment_method', 'instapay');

        $rules = [
            'project_details' => ['required', 'string', 'min:10', 'max:5000'],
            'reference_links' => ['nullable', 'string', 'max:500'],
            'deadline_date' => ['nullable', 'date', 'after_or_equal:today'],
            'promo_code' => ['nullable', 'string', 'max:64'],
        ];

        if ($isQuote) {
            $rules['phone'] = ['required', 'string', 'min:6', 'max:120'];
            $rules['screenshot'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        } else {
            $rules['payment_method'] = ['required', 'string', Rule::in([
                'instapay', 'telda', 'e_wallet', 'paypal', 'binance',
            ])];
            $rules['phone'] = ['required', 'string', 'min:3', 'max:120'];
            $rules['screenshot'] = ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        }

        $validated = $request->validate($rules);

        $originalAmount = $isQuote ? 0.0 : round((float) $service->price_egp, 2);
        $discountAmount = 0.0;
        $finalAmount = $originalAmount;
        $appliedPromo = null;

        $rawPromo = ! $isQuote ? trim((string) ($validated['promo_code'] ?? '')) : '';
        if ($rawPromo !== '') {
            $eval = $this->promoCodeService->evaluateForService($rawPromo, $service);
            if (! $eval['valid']) {
                throw ValidationException::withMessages([
                    'promo_code' => $eval['error'],
                ]);
            }
            $appliedPromo = $eval['promo'];
            $discountAmount = $eval['discount_amount'];
            $finalAmount = $eval['final_price'];
        }

        $screenshotPath = $request->hasFile('screenshot')
            ? $request->file('screenshot')->store("service-order-proofs/user-{$client->id}", 'local')
            : null;

        $order = DB::transaction(function () use (
            $client,
            $service,
            $validated,
            $paymentMethod,
            $appliedPromo,
            $originalAmount,
            $discountAmount,
            $finalAmount,
            $screenshotPath,
            $request
        ): ServiceOrder {
            if ($appliedPromo) {
                $lockedPromo = PromoCode::query()->lockForUpdate()->find($appliedPromo->id);
                if (! $lockedPromo || ! $lockedPromo->isUsable()) {
                    throw ValidationException::withMessages([
                        'promo_code' => 'This promo code is no longer valid or has reached its usage limit.',
                    ]);
                }
                $lockedPromo->increment('used_count');
            }

            $order = ServiceOrder::query()->create([
                'order_code' => ServiceOrder::generateOrderCode(),
                'service_id' => $service->id,
                'user_id' => $client->id,
                'provider_id' => $service->user_id,
                'project_details' => trim((string) $validated['project_details']),
                'reference_links' => isset($validated['reference_links']) && trim((string) $validated['reference_links']) !== ''
                    ? trim((string) $validated['reference_links'])
                    : null,
                'deadline_date' => $validated['deadline_date'] ?? null,
                'sender_contact' => trim((string) $validated['phone']),
                'payment_method' => $paymentMethod,
                'promo_code_id' => $appliedPromo?->id,
                'promo_code_snapshot' => $appliedPromo?->code,
                'original_amount' => $originalAmount,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'screenshot_path' => $screenshotPath,
                'status' => ServiceOrder::STATUS_PENDING_VERIFICATION,
            ]);

            ActivityLogger::log(
                action: 'service_order.submitted',
                subject: $order,
                meta: [
                    'order_code' => $order->order_code,
                    'service_id' => $service->id,
                    'payment_method' => $order->payment_method,
                    'final_amount' => $finalAmount,
                ],
                actor: $client,
                ip: $request->ip()
            );

            return $order;
        });

        $order->load(['service', 'client', 'provider']);
        $this->notifications->notifyServiceOrderSubmitted($order);

        return redirect()
            ->route('services.orders.index')
            ->with('status', "Order {$order->order_code} submitted successfully! Status: Pending Payment Verification.");
    }

    public function myOrders(Request $request): View
    {
        $orders = ServiceOrder::query()
            ->with(['service', 'provider'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('services.orders', [
            'orders' => $orders,
        ]);
    }

    public function orderScreenshot(Request $request, ServiceOrder $serviceOrder): BinaryFileResponse
    {
        $user = $request->user();
        $allowed = $user->isSuperAdmin()
            || (int) $serviceOrder->user_id === (int) $user->id
            || (int) $serviceOrder->provider_id === (int) $user->id;

        abort_unless($allowed, 403);
        abort_unless($serviceOrder->hasScreenshot(), 404);

        return response()->file(Storage::disk('local')->path($serviceOrder->screenshot_path), [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
