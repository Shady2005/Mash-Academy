<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class ServiceOrder extends Model
{
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING_VERIFICATION,
        self::STATUS_IN_PROGRESS,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
    ];

    public const METHOD_CUSTOM_QUOTE = 'custom_quote';

    public const ALLOWED_PAYMENT_METHODS = [
        PaymentRequest::METHOD_INSTAPAY,
        PaymentRequest::METHOD_TELDA,
        PaymentRequest::METHOD_E_WALLET,
        PaymentRequest::METHOD_PAYPAL,
        PaymentRequest::METHOD_BINANCE,
        self::METHOD_CUSTOM_QUOTE,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_code',
        'service_id',
        'user_id',
        'provider_id',
        'project_details',
        'reference_links',
        'deadline_date',
        'sender_contact',
        'payment_method',
        'promo_code_id',
        'promo_code_snapshot',
        'original_amount',
        'discount_amount',
        'final_amount',
        'screenshot_path',
        'status',
        'admin_notes',
        'approved_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline_date' => 'date',
            'original_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static function generateOrderCode(): string
    {
        $maxId = (int) static::query()->max('id');
        $num = 1001 + $maxId;

        while (static::query()->where('order_code', "SV-{$num}")->exists()) {
            $num++;
        }

        return "SV-{$num}";
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id')->withTrashed();
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function hasScreenshot(): bool
    {
        return ! empty($this->screenshot_path) && Storage::disk('local')->exists($this->screenshot_path);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function pipelineStep(): int
    {
        return match ($this->status) {
            self::STATUS_PENDING_VERIFICATION => 1,
            self::STATUS_IN_PROGRESS => 2,
            self::STATUS_UNDER_REVIEW => 3,
            self::STATUS_COMPLETED => 4,
            default => 0,
        };
    }

    public function statusLabel(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();

        return match ($this->status) {
            self::STATUS_PENDING_VERIFICATION => $lang === 'ar' ? 'بانتظار مراجعة الدفع' : 'Pending Verification',
            self::STATUS_IN_PROGRESS => $lang === 'ar' ? 'قيد التنفيذ' : 'In Progress',
            self::STATUS_UNDER_REVIEW => $lang === 'ar' ? 'قيد المراجعة النهائية' : 'Under Review',
            self::STATUS_COMPLETED => $lang === 'ar' ? 'مكتمل' : 'Completed',
            self::STATUS_REJECTED => $lang === 'ar' ? 'مرفوض' : 'Rejected',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_VERIFICATION => 'bg-warning text-dark',
            self::STATUS_IN_PROGRESS => 'bg-crimson',
            self::STATUS_UNDER_REVIEW => 'bg-black-badge',
            self::STATUS_COMPLETED => 'bg-success',
            self::STATUS_REJECTED => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function paymentMethodLabel(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();

        return match ($this->payment_method) {
            self::METHOD_CUSTOM_QUOTE => $lang === 'ar' ? 'عرض سعر مخصص' : 'Custom Quote',
            PaymentRequest::METHOD_E_WALLET => $lang === 'ar' ? 'محفظة إلكترونية / فودافون كاش' : 'Vodafone Cash / E-Wallet',
            PaymentRequest::METHOD_TELDA => $lang === 'ar' ? 'تيلدا (Telda)' : 'Telda',
            PaymentRequest::METHOD_PAYPAL => $lang === 'ar' ? 'باي بال (PayPal)' : 'PayPal',
            PaymentRequest::METHOD_BINANCE => $lang === 'ar' ? 'بينانس باي (Binance Pay)' : 'Binance Pay',
            default => $lang === 'ar' ? 'إنستا باي (InstaPay)' : 'InstaPay',
        };
    }
}
