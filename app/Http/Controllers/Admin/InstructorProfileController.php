<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInstructorProfileRequest;
use App\Models\AcademySetting;
use App\Models\Course;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InstructorProfileController extends Controller
{
    public function edit(Request $request): View
    {
        Gate::authorize('manage-instructor-profile');

        $instructor = $request->user();
        $coursesCount = Course::query()
            ->where('created_by', $instructor->id)
            ->count();

        return view('admin.instructor-profile.edit', [
            'instructor' => $instructor,
            'coursesCount' => $coursesCount,
            'globalInstaPayQrUrl' => AcademySetting::instapayQrUrl(),
            'globalInstaPayNote' => AcademySetting::getValue('instapay_account_note'),
        ]);
    }

    public function update(UpdateInstructorProfileRequest $request): RedirectResponse
    {
        Gate::authorize('manage-instructor-profile');

        $instructor = $request->user();
        $validated = $request->validated();

        $instructor->name = trim((string) $validated['name']);
        $instructor->instructor_title = $this->nullableTrim($validated['instructor_title'] ?? null);
        $instructor->instructor_title_ar = $this->nullableTrim($validated['instructor_title_ar'] ?? null);
        $instructor->instructor_bio = $this->nullableTrim($validated['instructor_bio'] ?? null);
        $instructor->instructor_bio_ar = $this->nullableTrim($validated['instructor_bio_ar'] ?? null);
        $instructor->portfolio_url = $this->nullableTrim($validated['portfolio_url'] ?? null);
        $instructor->linkedin_url = $this->nullableTrim($validated['linkedin_url'] ?? null);
        $instructor->github_url = $this->nullableTrim($validated['github_url'] ?? null);
        $instructor->instapay_note = $this->nullableTrim($validated['instapay_note'] ?? null);

        // Regional Payment Fields (Inside Egypt & Outside Egypt)
        $optionalTextFields = [
            'instapay_handle_or_link',
            'wallet_number',
            'paypal_link_or_email',
            'binance_pay_id',
            'outside_egypt_contact_phone',
            'outside_egypt_bank_contact_en',
            'outside_egypt_bank_contact_ar',
        ];
        foreach ($optionalTextFields as $field) {
            if (array_key_exists($field, $validated)) {
                $instructor->{$field} = $this->nullableTrim($validated[$field]);
            }
        }

        if (array_key_exists('telda_username', $validated)) {
            $cleanTelda = $this->nullableTrim($validated['telda_username']);
            $instructor->telda_username = $cleanTelda !== null
                ? (str_starts_with($cleanTelda, '@') ? $cleanTelda : '@'.$cleanTelda)
                : null;
        }

        // Toggle switches: only update if payment section toggles were submitted OR explicitly passed
        $togglesSubmitted = $request->boolean('payment_toggles_present');
        foreach (['instapay_active', 'wallet_active', 'telda_enabled', 'paypal_active', 'binance_active'] as $toggle) {
            if ($togglesSubmitted || $request->has($toggle)) {
                $instructor->{$toggle} = $request->boolean($toggle);
            }
        }

        if ($request->hasFile('avatar')) {
            if ($instructor->avatar_path && Storage::disk('public')->exists($instructor->avatar_path)) {
                Storage::disk('public')->delete($instructor->avatar_path);
            }
            $instructor->avatar_path = $request->file('avatar')->store('instructors/avatars', 'public');
        }

        $qrUploads = [
            'instapay_qr' => ['col' => 'instapay_qr_path', 'dir' => 'instructors/instapay-qr'],
            'wallet_qr' => ['col' => 'wallet_qr_path', 'dir' => 'instructors/wallet-qr'],
            'telda_qr' => ['col' => 'telda_qr_path', 'dir' => 'instructors/telda-qr'],
            'paypal_qr' => ['col' => 'paypal_qr_path', 'dir' => 'instructors/paypal-qr'],
            'binance_qr' => ['col' => 'binance_qr_path', 'dir' => 'instructors/binance-qr'],
        ];
        foreach ($qrUploads as $inputName => $cfg) {
            if ($request->hasFile($inputName)) {
                $col = $cfg['col'];
                if ($instructor->{$col} && Storage::disk('public')->exists($instructor->{$col})) {
                    Storage::disk('public')->delete($instructor->{$col});
                }
                $instructor->{$col} = $request->file($inputName)->store($cfg['dir'], 'public');
            }
        }

        $instructor->save();

        ActivityLogger::log(
            action: 'instructor_profile.updated',
            subject: $instructor,
            meta: [
                'has_avatar' => (bool) $instructor->avatar_path,
                'has_portfolio' => (bool) $instructor->portfolio_url,
                'has_personal_instapay_qr' => (bool) $instructor->instapay_qr_path,
                'active_methods' => [
                    'instapay' => (bool) $instructor->instapay_active,
                    'wallet' => (bool) $instructor->wallet_active,
                    'paypal' => (bool) $instructor->paypal_active,
                    'binance' => (bool) $instructor->binance_active,
                ],
            ],
            actor: $instructor,
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.instructor-profile.edit')
            ->with('status', 'Instructor profile and payment settings (Inside & Outside Egypt) updated successfully.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        Gate::authorize('manage-instructor-profile');

        $instructor = $request->user();
        if ($instructor->avatar_path && Storage::disk('public')->exists($instructor->avatar_path)) {
            Storage::disk('public')->delete($instructor->avatar_path);
        }

        $instructor->avatar_path = null;
        $instructor->save();

        ActivityLogger::log(
            action: 'instructor_profile.avatar_deleted',
            subject: $instructor,
            actor: $instructor,
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.instructor-profile.edit')
            ->with('status', 'Profile photo removed.');
    }

    public function destroyInstaPayQr(Request $request): RedirectResponse
    {
        return $this->destroyPaymentQr($request, 'instapay');
    }

    public function destroyPaymentQr(Request $request, string $method): RedirectResponse
    {
        Gate::authorize('manage-instructor-profile');

        $map = [
            'instapay' => ['col' => 'instapay_qr_path', 'label' => 'Personal default InstaPay QR code'],
            'wallet' => ['col' => 'wallet_qr_path', 'label' => 'E-Wallet QR code'],
            'telda' => ['col' => 'telda_qr_path', 'label' => 'Telda QR code'],
            'paypal' => ['col' => 'paypal_qr_path', 'label' => 'PayPal QR code'],
            'binance' => ['col' => 'binance_qr_path', 'label' => 'Binance Pay QR code'],
        ];

        abort_unless(isset($map[$method]), 404);

        $col = $map[$method]['col'];
        $instructor = $request->user();
        if ($instructor->{$col} && Storage::disk('public')->exists($instructor->{$col})) {
            Storage::disk('public')->delete($instructor->{$col});
        }

        $instructor->{$col} = null;
        $instructor->save();

        ActivityLogger::log(
            action: "instructor_profile.{$method}_qr_deleted",
            subject: $instructor,
            actor: $instructor,
            ip: $request->ip()
        );

        return redirect()
            ->route('admin.instructor-profile.edit')
            ->with('status', $map[$method]['label'].' removed.');
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
