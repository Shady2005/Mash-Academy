<?php

namespace App\Models;

use App\Enums\UserRole;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Staff roles that teach courses and appear in "Meet Our Instructors".
     *
     * @var list<string>
     */
    public const INSTRUCTOR_ROLES = [
        UserRole::SuperAdmin1->value,
        UserRole::SuperAdmin2->value,
        UserRole::Teacher->value,
    ];

    /**
     * Strictly exclude `role`, `staff_role_key`, `is_active`, `must_change_password`,
     * and `last_login_at` from mass assignment to prevent privilege escalation.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'must_change_password' => 'boolean',
            'instapay_active' => 'boolean',
            'wallet_active' => 'boolean',
            'telda_enabled' => 'boolean',
            'paypal_active' => 'boolean',
            'binance_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->role === null) {
                $user->role = UserRole::Student;
            }

            $role = $user->role instanceof UserRole
                ? $user->role
                : UserRole::from((string) $user->role);

            if ($role->isStaff()) {
                $duplicateExists = static::withTrashed()
                    ->where('role', $role->value)
                    ->when($user->exists, fn ($query) => $query->where('id', '!=', $user->id))
                    ->exists();

                if ($duplicateExists) {
                    throw new DomainException(
                        "Only one account may hold the '{$role->label()}' role. Exactly 4 staff accounts are permitted."
                    );
                }

                $otherStaffCount = static::withTrashed()
                    ->whereIn('role', UserRole::staffValues())
                    ->when($user->exists, fn ($query) => $query->where('id', '!=', $user->id))
                    ->count();

                if ($otherStaffCount >= 4) {
                    throw new DomainException('Cannot exceed the maximum of 4 staff accounts.');
                }

                $user->staff_role_key = $role->value;
            } else {
                $user->staff_role_key = null;
            }
        });
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->isSuperAdmin() ?? false;
    }

    public function isStaff(): bool
    {
        return $this->role?->isStaff() ?? false;
    }

    public function isTeacher(): bool
    {
        return $this->role === UserRole::Teacher;
    }

    public function isSupport(): bool
    {
        return $this->role === UserRole::Support;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        if ($this->role === null) {
            return false;
        }

        foreach ($roles as $role) {
            $expected = $role instanceof UserRole ? $role->value : $role;
            if ($this->role->value === $expected) {
                return true;
            }
        }

        return false;
    }

    public function isInstructor(): bool
    {
        return $this->isSuperAdmin() || $this->isTeacher();
    }

    public function isBlocked(): bool
    {
        return (bool) $this->is_blocked;
    }

    /**
     * Determine whether $actor is permitted to block/unblock this account.
     * - Super Admins (1 & 2) can NEVER be blocked by anyone.
     * - Nobody can block themselves.
     * - Students can be blocked/unblocked by ALL 4 active staff roles.
     * - Non-super-admin staff (Teacher/Support) can only be blocked/unblocked by Super Admins.
     */
    public function canBeBlockedBy(User $actor): bool
    {
        if (! $actor->is_active || $actor->isBlocked() || ! $actor->isStaff()) {
            return false;
        }

        if ($this->id === $actor->id || $this->isSuperAdmin()) {
            return false;
        }

        if ($this->isStudent()) {
            return true;
        }

        return $actor->isSuperAdmin();
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(self::class, 'blocked_by')->withTrashed();
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function instapayQrUrl(): ?string
    {
        if (! $this->instapay_qr_path) {
            return null;
        }

        return Storage::disk('public')->url($this->instapay_qr_path);
    }

    public function walletQrUrl(): ?string
    {
        return $this->wallet_qr_path ? Storage::disk('public')->url($this->wallet_qr_path) : null;
    }

    public function teldaQrUrl(): ?string
    {
        return $this->telda_qr_path ? Storage::disk('public')->url($this->telda_qr_path) : null;
    }

    public function formattedTeldaUsername(): ?string
    {
        $raw = trim((string) ($this->telda_username ?? ''));
        if ($raw === '') {
            return null;
        }

        return str_starts_with($raw, '@') ? $raw : '@'.$raw;
    }

    public function paypalQrUrl(): ?string
    {
        return $this->paypal_qr_path ? Storage::disk('public')->url($this->paypal_qr_path) : null;
    }

    public function binanceQrUrl(): ?string
    {
        return $this->binance_qr_path ? Storage::disk('public')->url($this->binance_qr_path) : null;
    }

    /**
     * Build structured Inside Egypt & Outside Egypt payment methods for student checkout.
     *
     * @param  array{url: ?string, note: ?string, source: string}|null  $instapayOverride
     * @return array<string, mixed>
     */
    public function resolveCheckoutPaymentMethods(?array $instapayOverride = null, string $itemTitle = '', ?string $locale = null): array
    {
        $lang = $locale ?? App::getLocale();
        $instapayUrl = $instapayOverride['url'] ?? ($this->instapayQrUrl() ?: AcademySetting::instapayQrUrl());
        $instapayNote = $instapayOverride['note'] ?? ($this->instapay_note ?: AcademySetting::getValue('instapay_account_note'));
        $instapaySource = $instapayOverride['source'] ?? ($this->instapayQrUrl() ? 'instructor' : (AcademySetting::instapayQrUrl() ? 'global' : 'none'));

        $instapayEnabled = $this->instapay_active === null ? true : (bool) $this->instapay_active;
        // Keep InstaPay available if course/package explicitly overrode QR OR if no other method is active
        $walletEnabled = (bool) $this->wallet_active;
        $teldaEnabled = (bool) $this->telda_enabled;
        $paypalEnabled = (bool) $this->paypal_active;
        $binanceEnabled = (bool) $this->binance_active;

        if (! $instapayEnabled && ! $walletEnabled && ! $teldaEnabled && ! $paypalEnabled && ! $binanceEnabled) {
            $instapayEnabled = true;
        }

        $insideEgypt = [];
        if ($instapayEnabled) {
            $insideEgypt[] = [
                'key' => PaymentRequest::METHOD_INSTAPAY,
                'label' => $lang === 'ar' ? 'إنستا باي (InstaPay)' : 'InstaPay',
                'icon' => 'bi-qr-code-scan',
                'qr_url' => $instapayUrl,
                'account_label' => $lang === 'ar' ? 'عنوان / رابط إنستا باي' : 'InstaPay Handle / Link',
                'account_value' => $this->instapay_handle_or_link,
                'note' => $instapayNote,
                'source' => $instapaySource,
            ];
        }
        if ($walletEnabled) {
            $insideEgypt[] = [
                'key' => PaymentRequest::METHOD_E_WALLET,
                'label' => $lang === 'ar' ? 'فودافون كاش / محفظة إلكترونية' : 'Vodafone Cash / E-Wallet',
                'icon' => 'bi-phone-fill',
                'qr_url' => $this->walletQrUrl(),
                'account_label' => $lang === 'ar' ? 'رقم المحفظة الإلكترونية' : 'E-Wallet Number (Vodafone / Etisalat / Orange)',
                'account_value' => $this->wallet_number,
                'note' => $lang === 'ar'
                    ? 'حوّل المبلغ المطلوب إلى رقم المحفظة الإلكترونية أو امسح رمز الـ QR ثم ارفع صورة الإيصال.'
                    : 'Transfer the exact final amount to the E-Wallet number or scan the QR code, then upload your screenshot.',
                'source' => 'instructor',
            ];
        }
        if ($teldaEnabled) {
            $insideEgypt[] = [
                'key' => PaymentRequest::METHOD_TELDA,
                'label' => $lang === 'ar' ? 'تيلدا (Telda)' : 'Telda',
                'icon' => 'bi-credit-card-2-front-fill',
                'qr_url' => $this->teldaQrUrl(),
                'account_label' => $lang === 'ar' ? 'اسم المستخدم على تيلدا (Telda Username)' : 'Telda Username',
                'account_value' => $this->formattedTeldaUsername(),
                'note' => $lang === 'ar'
                    ? 'حوّل المبلغ عبر تطبيق تيلدا إلى اسم المستخدم الموضح أعلاه، ثم ارفع صورة إيصال التحويل بالأسفل.'
                    : 'Transfer the amount via Telda to the username above, then upload the transfer screenshot below.',
                'source' => 'instructor',
            ];
        }

        $outsideEgypt = [];
        if ($paypalEnabled) {
            $outsideEgypt[] = [
                'key' => PaymentRequest::METHOD_PAYPAL,
                'label' => $lang === 'ar' ? 'باي بال (PayPal)' : 'PayPal',
                'icon' => 'bi-paypal',
                'qr_url' => $this->paypalQrUrl(),
                'account_label' => $lang === 'ar' ? 'رابط أو بريد PayPal' : 'PayPal.me Link / Email',
                'account_value' => $this->paypal_link_or_email,
                'note' => $lang === 'ar'
                    ? 'حوّل المبلغ عبر PayPal باستخدام الرابط أو الـ QR ثم ارفع لقطة شاشة لتأكيد التحويل.'
                    : 'Send payment via PayPal using the QR code or link/email below, then upload your confirmation screenshot.',
                'source' => 'instructor',
            ];
        }
        if ($binanceEnabled) {
            $outsideEgypt[] = [
                'key' => PaymentRequest::METHOD_BINANCE,
                'label' => $lang === 'ar' ? 'بينانس باي (Binance Pay)' : 'Binance Pay',
                'icon' => 'bi-currency-bitcoin',
                'qr_url' => $this->binanceQrUrl(),
                'account_label' => $lang === 'ar' ? 'معرّف Binance Pay / عنوان USDT' : 'Binance Pay ID / USDT Address',
                'account_value' => $this->binance_pay_id,
                'note' => $lang === 'ar'
                    ? 'حوّل عبر Binance Pay باستخدام رمز الـ QR أو المعرّف ثم ارفع صورة تأكيد التحويل.'
                    : 'Send payment via Binance Pay using the QR code or Pay ID below, then upload your transfer confirmation screenshot.',
                'source' => 'instructor',
            ];
        }

        $contactPhone = $this->outside_egypt_contact_phone
            ?: (AcademySetting::getValue('whatsapp_number') ?: AcademySetting::getValue('contact_phone'));

        $defaultEn = $contactPhone
            ? "If none of these methods are available for you, contact us on {$contactPhone} to receive the Bank Account Details (IBAN/SWIFT) for direct transfer."
            : 'If none of these methods are available for you, contact our team via WhatsApp to receive the Bank Account Details (IBAN/SWIFT) for direct transfer.';

        $defaultAr = $contactPhone
            ? "لو مش متاح ليك الدفع عبر باي بال أو بينانس، تواصل معانا على رقم {$contactPhone} لاستلام بيانات الحساب البنكي للتحويل."
            : 'لو مش متاح ليك الدفع عبر باي بال أو بينانس، تواصل معانا عبر واتساب لاستلام بيانات الحساب البنكي للتحويل.';

        $bankNote = $lang === 'ar'
            ? ($this->outside_egypt_bank_contact_ar ?: $defaultAr)
            : ($this->outside_egypt_bank_contact_en ?: $defaultEn);

        $allEnabled = array_merge($insideEgypt, $outsideEgypt);
        $defaultMethod = $allEnabled[0]['key'] ?? PaymentRequest::METHOD_INSTAPAY;

        return [
            'inside_egypt' => $insideEgypt,
            'outside_egypt' => $outsideEgypt,
            'all_enabled' => $allEnabled,
            'enabled_keys' => array_column($allEnabled, 'key'),
            'default_method' => $defaultMethod,
            'bank_contact_phone' => $contactPhone,
            'bank_contact_note' => $bankNote,
            'bank_whatsapp_url' => \App\Support\WhatsAppHelper::forBankDetails($contactPhone, $itemTitle, $lang),
        ];
    }

    public function localizedInstructorTitle(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();
        if ($lang === 'ar' && ! empty($this->instructor_title_ar)) {
            return $this->instructor_title_ar;
        }

        return (string) ($this->instructor_title ?: ($this->role?->label() ?? 'Instructor'));
    }

    public function localizedInstructorBio(?string $locale = null): string
    {
        $lang = $locale ?? App::getLocale();
        if ($lang === 'ar' && ! empty($this->instructor_bio_ar)) {
            return $this->instructor_bio_ar;
        }

        return (string) ($this->instructor_bio ?? '');
    }

    public function dashboardRoute(): string
    {
        return $this->isStaff() ? route('admin.dashboard') : route('student.dashboard');
    }

    public function policyAcceptances(): HasMany
    {
        return $this->hasMany(PolicyAcceptance::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'actor_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'created_by');
    }

    public function paymentRequests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function finalProjectSubmissions(): HasMany
    {
        return $this->hasMany(FinalProjectSubmission::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
