<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class Service extends Model
{
    use SoftDeletes;

    public const PRICING_FIXED = 'fixed';
    public const PRICING_FROM = 'from';
    public const PRICING_QUOTE = 'quote';

    public const PRICING_MODES = [
        self::PRICING_FIXED,
        self::PRICING_FROM,
        self::PRICING_QUOTE,
    ];

    /**
     * @var array<string, array{en: string, ar: string, icon: string}>
     */
    public const CATEGORIES = [
        'web' => ['en' => 'Web Development', 'ar' => 'تطوير المواقع', 'icon' => 'bi-code-slash'],
        'mobile' => ['en' => 'Mobile Apps', 'ar' => 'تطبيقات الموبايل', 'icon' => 'bi-phone'],
        'design' => ['en' => 'UI/UX Design', 'ar' => 'تصميم UI/UX', 'icon' => 'bi-palette'],
        'data' => ['en' => 'Database & Systems', 'ar' => 'قواعد البيانات والأنظمة', 'icon' => 'bi-database-gear'],
        'video' => ['en' => 'Video Production', 'ar' => 'إنتاج ومونتاج الفيديو', 'icon' => 'bi-camera-reels'],
        'consult' => ['en' => 'Consulting', 'ar' => 'الاستشارات التقنية', 'icon' => 'bi-briefcase'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'icon_or_cover',
        'title_en',
        'title_ar',
        'description_en',
        'description_ar',
        'deliverables_json',
        'pricing_mode',
        'price_egp',
        'delivery_days',
        'is_published',
        'instapay_handle',
        'instapay_qr_path',
        'telda_username',
        'telda_qr_path',
        'wallet_number',
        'wallet_qr_path',
        'paypal_link',
        'paypal_qr_path',
        'binance_pay_id',
        'binance_qr_path',
        'whatsapp_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deliverables_json' => 'array',
            'price_egp' => 'decimal:2',
            'delivery_days' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class)->latest();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function localizedTitle(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();
        if ($lang === 'ar' && ! empty($this->title_ar)) {
            return $this->title_ar;
        }

        return $this->title_en;
    }

    public function localizedDescription(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();
        if ($lang === 'ar' && ! empty($this->description_ar)) {
            return $this->description_ar;
        }

        return $this->description_en;
    }

    public function categoryLabel(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();
        $meta = self::CATEGORIES[$this->category] ?? ['en' => ucfirst((string) $this->category), 'ar' => ucfirst((string) $this->category)];

        return $lang === 'ar' ? $meta['ar'] : $meta['en'];
    }

    public function categoryIcon(): string
    {
        return self::CATEGORIES[$this->category]['icon'] ?? 'bi-briefcase';
    }

    /**
     * @return list<string>
     */
    public function localizedDeliverables(?string $locale = null): array
    {
        $lang = $locale ?? App::getLocale();
        $raw = $this->deliverables_json;
        if (! is_array($raw)) {
            return [];
        }

        $list = [];
        foreach ($raw as $item) {
            if (is_string($item)) {
                $clean = trim($item);
                if ($clean !== '') {
                    $list[] = $clean;
                }
            } elseif (is_array($item)) {
                $val = $lang === 'ar' && ! empty($item['ar'])
                    ? (string) $item['ar']
                    : (string) ($item['en'] ?? $item['ar'] ?? '');
                $clean = trim($val);
                if ($clean !== '') {
                    $list[] = $clean;
                }
            }
        }

        return $list;
    }

    public function isCustomQuote(): bool
    {
        return $this->pricing_mode === self::PRICING_QUOTE || $this->price_egp === null || (float) $this->price_egp <= 0;
    }

    public function formattedPrice(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();

        if ($this->pricing_mode === self::PRICING_QUOTE || $this->price_egp === null) {
            return $lang === 'ar' ? 'عرض سعر مخصص' : 'Custom Quote';
        }

        $amount = number_format((float) $this->price_egp, 0);
        if ($this->pricing_mode === self::PRICING_FROM) {
            return $lang === 'ar' ? "يبدأ من {$amount} ج.م" : "From {$amount} EGP";
        }

        return $lang === 'ar' ? "{$amount} ج.م" : "{$amount} EGP";
    }

    public function approxUsdPrice(): ?int
    {
        if ($this->pricing_mode === self::PRICING_QUOTE || $this->price_egp === null || (float) $this->price_egp <= 0) {
            return null;
        }

        $rate = max(1.0, (float) AcademySetting::getValue('services_usd_rate', '50'));

        return max(1, (int) round(((float) $this->price_egp) / $rate));
    }

    public function coverUrl(): ?string
    {
        if (! $this->icon_or_cover) {
            return null;
        }

        if (str_starts_with($this->icon_or_cover, 'http://') || str_starts_with($this->icon_or_cover, 'https://')) {
            return $this->icon_or_cover;
        }

        return Storage::disk('public')->url($this->icon_or_cover);
    }

    public function fileUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Resolve Inside Egypt & Outside Egypt payment methods for this service,
     * merging per-service overrides with automatic fallback to the service owner's profile settings.
     *
     * @return array<string, mixed>
     */
    public function resolvePaymentMethods(?string $locale = null): array
    {
        $lang = $locale ?? App::getLocale();
        $provider = $this->provider ?? new User();

        // Clone provider attributes in-memory so service-level overrides cleanly take precedence
        $effective = clone $provider;

        if ($this->instapay_qr_path) {
            $effective->instapay_qr_path = $this->instapay_qr_path;
            $effective->instapay_active = true;
        }
        if ($this->instapay_handle) {
            $effective->instapay_handle_or_link = $this->instapay_handle;
            $effective->instapay_active = true;
        }
        if ($this->telda_qr_path) {
            $effective->telda_qr_path = $this->telda_qr_path;
            $effective->telda_enabled = true;
        }
        if ($this->telda_username) {
            $effective->telda_username = $this->telda_username;
            $effective->telda_enabled = true;
        }
        if ($this->wallet_qr_path) {
            $effective->wallet_qr_path = $this->wallet_qr_path;
            $effective->wallet_active = true;
        }
        if ($this->wallet_number) {
            $effective->wallet_number = $this->wallet_number;
            $effective->wallet_active = true;
        }
        if ($this->paypal_qr_path) {
            $effective->paypal_qr_path = $this->paypal_qr_path;
            $effective->paypal_active = true;
        }
        if ($this->paypal_link) {
            $effective->paypal_link_or_email = $this->paypal_link;
            $effective->paypal_active = true;
        }
        if ($this->binance_qr_path) {
            $effective->binance_qr_path = $this->binance_qr_path;
            $effective->binance_active = true;
        }
        if ($this->binance_pay_id) {
            $effective->binance_pay_id = $this->binance_pay_id;
            $effective->binance_active = true;
        }
        if ($this->whatsapp_number) {
            $effective->outside_egypt_contact_phone = $this->whatsapp_number;
        }

        $instapayOverride = null;
        if ($this->instapay_qr_path) {
            $instapayOverride = [
                'url' => $this->fileUrl($this->instapay_qr_path),
                'note' => $effective->instapay_note ?: AcademySetting::getValue('instapay_account_note'),
                'source' => 'instructor',
            ];
        }

        return $effective->resolveCheckoutPaymentMethods(
            instapayOverride: $instapayOverride,
            itemTitle: $this->localizedTitle($lang),
            locale: $lang
        );
    }
}
