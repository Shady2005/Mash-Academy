<?php

namespace App\Http\Requests\Student;

use App\Models\PaymentRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isStudent() || $this->user()?->isSuperAdmin());
    }

    /**
     * Strictly validate payment method, sender phone/account ID, transfer screenshot, and optional promo code.
     * Name and email are NEVER accepted from the client; they are always taken from the authenticated student.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $method = (string) $this->input('payment_method', PaymentRequest::METHOD_INSTAPAY);
        $allowsHandleOrEmail = in_array($method, [
            PaymentRequest::METHOD_TELDA,
            PaymentRequest::METHOD_PAYPAL,
            PaymentRequest::METHOD_BINANCE,
        ], true);

        return [
            'payment_method' => ['nullable', 'string', Rule::in(PaymentRequest::ALLOWED_METHODS)],
            'phone' => $allowsHandleOrEmail
                ? ['required', 'string', 'min:3', 'max:120']
                : ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'promo_code' => ['nullable', 'string', 'max:64'],
            'screenshot' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Please provide your phone number for payment confirmation.',
            'phone.regex' => 'Please enter a valid phone number.',
            'screenshot.required' => 'Please upload your InstaPay transfer screenshot.',
            'screenshot.mimes' => 'The transfer screenshot must be a JPG, PNG, or WebP image.',
            'screenshot.max' => 'The transfer screenshot may not exceed 5 MB.',
        ];
    }
}
