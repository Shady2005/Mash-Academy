<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class PaymentRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const METHOD_INSTAPAY = 'instapay';

    public const METHOD_E_WALLET = 'e_wallet';

    public const METHOD_TELDA = 'telda';

    public const METHOD_PAYPAL = 'paypal';

    public const METHOD_BINANCE = 'binance';

    /**
     * @var list<string>
     */
    public const ALLOWED_METHODS = [
        self::METHOD_INSTAPAY,
        self::METHOD_E_WALLET,
        self::METHOD_TELDA,
        self::METHOD_PAYPAL,
        self::METHOD_BINANCE,
    ];

    /**
     * Explicitly exclude `user_id`, `status`, `reviewed_by`, `reviewed_at` from mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'course_package_id',
        'consultation_id',
        'promo_code_id',
        'promo_code_snapshot',
        'original_price',
        'discount_amount',
        'final_price',
        'currency',
        'payment_method',
        'name',
        'email',
        'phone',
        'screenshot_path',
        'admin_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'final_price' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function paymentMethodLabel(?string $locale = null): string
    {
        $lang = $locale ?? app()->getLocale();
        $method = $this->payment_method ?: self::METHOD_INSTAPAY;

        return match ($method) {
            self::METHOD_E_WALLET => $lang === 'ar' ? 'محفظة إلكترونية / فودافون كاش' : 'Vodafone Cash / E-Wallet',
            self::METHOD_TELDA => $lang === 'ar' ? 'تيلدا (Telda)' : 'Telda',
            self::METHOD_PAYPAL => $lang === 'ar' ? 'باي بال (PayPal)' : 'PayPal',
            self::METHOD_BINANCE => $lang === 'ar' ? 'بينانس باي (Binance Pay)' : 'Binance Pay',
            default => $lang === 'ar' ? 'إنستا باي (InstaPay)' : 'InstaPay',
        };
    }

    public function paymentMethodBadgeClass(): string
    {
        return match ($this->payment_method ?: self::METHOD_INSTAPAY) {
            self::METHOD_E_WALLET => 'bg-danger',
            self::METHOD_TELDA => 'bg-black-badge',
            self::METHOD_PAYPAL => 'bg-primary',
            self::METHOD_BINANCE => 'bg-warning text-dark',
            default => 'bg-navy-accent',
        };
    }

    public function hasScreenshot(): bool
    {
        return ! empty($this->screenshot_path) && Storage::disk('local')->exists($this->screenshot_path);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    public function coursePackage(): BelongsTo
    {
        return $this->belongsTo(CoursePackage::class, 'course_package_id')->withTrashed();
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function isPackagePayment(): bool
    {
        return $this->course_package_id !== null;
    }

    public function isConsultationPayment(): bool
    {
        return $this->consultation_id !== null;
    }

    public function itemTitle(?string $locale = null): string
    {
        if ($this->isConsultationPayment()) {
            $topic = $this->consultation?->topic;

            return $topic ? "1-on-1 Consultation: {$topic}" : '1-on-1 Consultation';
        }

        if ($this->isPackagePayment()) {
            return $this->coursePackage?->localizedTitle($locale) ?? 'Course Package';
        }

        return $this->course?->localizedTitle($locale) ?? 'Deleted Course';
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function enrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
