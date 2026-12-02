<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInstructorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && $user->is_active && $user->isInstructor());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'instructor_title' => ['nullable', 'string', 'max:160'],
            'instructor_title_ar' => ['nullable', 'string', 'max:160'],
            'instructor_bio' => ['nullable', 'string', 'max:2000'],
            'instructor_bio_ar' => ['nullable', 'string', 'max:2000'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'github_url' => ['nullable', 'url:http,https', 'max:255'],
            'avatar' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'instapay_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'instapay_note' => ['nullable', 'string', 'max:255'],
            'instapay_handle_or_link' => ['nullable', 'string', 'max:255'],
            'instapay_active' => ['nullable', 'boolean'],
            'wallet_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'wallet_number' => ['nullable', 'string', 'max:60'],
            'wallet_active' => ['nullable', 'boolean'],
            'telda_enabled' => ['nullable', 'boolean'],
            'telda_username' => ['nullable', 'string', 'max:100'],
            'telda_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'paypal_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'paypal_link_or_email' => ['nullable', 'string', 'max:255'],
            'paypal_active' => ['nullable', 'boolean'],
            'binance_qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'binance_pay_id' => ['nullable', 'string', 'max:255'],
            'binance_active' => ['nullable', 'boolean'],
            'outside_egypt_contact_phone' => ['nullable', 'string', 'max:40'],
            'outside_egypt_bank_contact_en' => ['nullable', 'string', 'max:1000'],
            'outside_egypt_bank_contact_ar' => ['nullable', 'string', 'max:1000'],
            'payment_toggles_present' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'portfolio_url.url' => 'Portfolio / Website URL must be a valid http:// or https:// link.',
            'linkedin_url.url' => 'LinkedIn URL must be a valid http:// or https:// link.',
            'github_url.url' => 'GitHub URL must be a valid http:// or https:// link.',
            'avatar.mimes' => 'Profile photo must be a PNG, JPG, JPEG, or WebP image.',
            'avatar.max' => 'Profile photo may not exceed 2 MB.',
            'instapay_qr.mimes' => 'InstaPay QR Code must be a PNG, JPG, JPEG, or WebP image.',
            'instapay_qr.max' => 'InstaPay QR Code may not exceed 4 MB.',
        ];
    }
}
