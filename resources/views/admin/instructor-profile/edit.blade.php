@extends('layouts.admin')

@section('title', __('messages.instructor_profile_qr'))
@section('page-title', __('messages.instructor_profile_qr'))

@section('content')
    <div class="row g-4">
        {{-- Public Instructor Profile & Regional Payment Settings Form --}}
        <div class="col-lg-8">
            <div class="card ma-card">
                <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">
                            <i class="bi bi-person-badge-fill me-2" aria-hidden="true"></i>Public Instructor Profile &amp; Regional Payment Settings
                        </h2>
                        <div class="small text-muted">
                            Manage your bilingual profile, portfolio URL, and payment methods for students <strong>Inside Egypt</strong> and <strong>Outside Egypt</strong>.
                        </div>
                    </div>
                    <span class="badge bg-navy">{{ $instructor->role->label() }}</span>
                </div>

                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.instructor-profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="payment_toggles_present" value="1">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label fw-semibold">Display Name <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name', $instructor->name) }}"
                                       class="form-control @error('name') is-invalid @enderror" required maxlength="120">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="avatar" class="form-label fw-semibold">Profile Photo / Avatar</label>
                                <input type="file" id="avatar" name="avatar" accept="image/png,image/jpeg,image/webp"
                                       class="form-control @error('avatar') is-invalid @enderror">
                                <div class="form-text">PNG, JPG, or WebP (max 2 MB). Square portrait recommended.</div>
                                @error('avatar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="instructor_title" class="form-label fw-semibold">Title / Role (English)</label>
                                <input type="text" id="instructor_title" name="instructor_title"
                                       value="{{ old('instructor_title', $instructor->instructor_title) }}"
                                       placeholder="e.g. Co-Founder & Lead Instructor"
                                       class="form-control @error('instructor_title') is-invalid @enderror" maxlength="160">
                                @error('instructor_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="instructor_title_ar" class="form-label fw-semibold">Title / Role (Arabic — العنوان الوظيفي)</label>
                                <input type="text" id="instructor_title_ar" name="instructor_title_ar" dir="rtl"
                                       value="{{ old('instructor_title_ar', $instructor->instructor_title_ar) }}"
                                       placeholder="مثال: شريك مؤسس ومحاضر رئيسي"
                                       class="form-control @error('instructor_title_ar') is-invalid @enderror" maxlength="160">
                                @error('instructor_title_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="instructor_bio" class="form-label fw-semibold">Short Bio (English)</label>
                                <textarea id="instructor_bio" name="instructor_bio" rows="3" maxlength="2000"
                                          placeholder="Highlight your teaching background, expertise, and focus areas..."
                                          class="form-control @error('instructor_bio') is-invalid @enderror">{{ old('instructor_bio', $instructor->instructor_bio) }}</textarea>
                                @error('instructor_bio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="instructor_bio_ar" class="form-label fw-semibold">Short Bio (Arabic — نبذة مختصرة)</label>
                                <textarea id="instructor_bio_ar" name="instructor_bio_ar" rows="3" dir="rtl" maxlength="2000"
                                          placeholder="نبذة مختصرة عن خبرتك التدريبية والتقنية..."
                                          class="form-control @error('instructor_bio_ar') is-invalid @enderror">{{ old('instructor_bio_ar', $instructor->instructor_bio_ar) }}</textarea>
                                @error('instructor_bio_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <hr class="my-2">
                                <h3 class="h6 fw-bold mb-1">
                                    <i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Portfolio &amp; Social Links
                                </h3>
                            </div>

                            <div class="col-12">
                                <label for="portfolio_url" class="form-label small fw-semibold">Portfolio / Personal Website URL</label>
                                <input type="url" id="portfolio_url" name="portfolio_url"
                                       value="{{ old('portfolio_url', $instructor->portfolio_url) }}"
                                       placeholder="https://your-portfolio.example.com"
                                       class="form-control @error('portfolio_url') is-invalid @enderror" maxlength="255">
                                @error('portfolio_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="linkedin_url" class="form-label small fw-semibold">LinkedIn Profile URL (Optional)</label>
                                <input type="url" id="linkedin_url" name="linkedin_url"
                                       value="{{ old('linkedin_url', $instructor->linkedin_url) }}"
                                       placeholder="https://www.linkedin.com/in/username"
                                       class="form-control @error('linkedin_url') is-invalid @enderror" maxlength="255">
                            </div>

                            <div class="col-md-6">
                                <label for="github_url" class="form-label small fw-semibold">GitHub Profile URL (Optional)</label>
                                <input type="url" id="github_url" name="github_url"
                                       value="{{ old('github_url', $instructor->github_url) }}"
                                       placeholder="https://github.com/username"
                                       class="form-control @error('github_url') is-invalid @enderror" maxlength="255">
                            </div>

                            {{-- ================================================================ --}}
                            {{-- SECTION A: INSIDE EGYPT (داخل مصر)                               --}}
                            {{-- ================================================================ --}}
                            <div class="col-12 mt-4">
                                <div class="border rounded-4 p-3 p-md-4" style="background-color: var(--ma-surface-subtle);">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                                        <div>
                                            <span class="badge bg-navy-accent mb-1">Section A · داخل مصر</span>
                                            <h3 class="h6 fw-bold mb-0">Inside Egypt Payment Methods</h3>
                                        </div>
                                        <span class="small text-muted">Shown to Egyptian students on checkout</span>
                                    </div>

                                    {{-- 1. InstaPay --}}
                                    <div class="border rounded-3 p-3 mb-3 bg-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="fw-bold small">
                                                <i class="bi bi-qr-code-scan text-navy me-1" aria-hidden="true"></i>1. InstaPay (إنستا باي)
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="instapay_active" name="instapay_active" value="1"
                                                       {{ old('instapay_active', $instructor->instapay_active ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="instapay_active">Active</label>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <label for="instapay_qr" class="form-label small fw-semibold">InstaPay QR Image</label>
                                                <input type="file" id="instapay_qr" name="instapay_qr" accept="image/png,image/jpeg,image/webp"
                                                       class="form-control form-control-sm @error('instapay_qr') is-invalid @enderror">
                                                @error('instapay_qr') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="instapay_handle_or_link" class="form-label small fw-semibold">IPA Address / Payment Link (Optional)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" id="instapay_handle_or_link" name="instapay_handle_or_link"
                                                           value="{{ old('instapay_handle_or_link', $instructor->instapay_handle_or_link) }}"
                                                           placeholder="e.g. name@instapay or ipn.eg/..."
                                                           class="form-control" maxlength="255">
                                                    <button type="button" class="btn btn-ma-outline" data-copy-target="#instapay_handle_or_link">{{ __('messages.copy') }}</button>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label for="instapay_note" class="form-label small fw-semibold">InstaPay Instructions / Note</label>
                                                <input type="text" id="instapay_note" name="instapay_note"
                                                       value="{{ old('instapay_note', $instructor->instapay_note) }}"
                                                       placeholder="e.g. Transfer exact course fee and upload screenshot"
                                                       class="form-control form-control-sm" maxlength="255">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 2. E-Wallets (Vodafone Cash / Etisalat Cash / Orange Cash) --}}
                                    <div class="border rounded-3 p-3 mb-3 bg-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="fw-bold small">
                                                <i class="bi bi-phone-fill text-danger me-1" aria-hidden="true"></i>2. E-Wallets — Vodafone Cash / Etisalat / Orange (محفظة إلكترونية)
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="wallet_active" name="wallet_active" value="1"
                                                       {{ old('wallet_active', $instructor->wallet_active) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="wallet_active">Active</label>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <label for="wallet_qr" class="form-label small fw-semibold">E-Wallet QR Image (Optional)</label>
                                                <input type="file" id="wallet_qr" name="wallet_qr" accept="image/png,image/jpeg,image/webp"
                                                       class="form-control form-control-sm @error('wallet_qr') is-invalid @enderror">
                                                @error('wallet_qr') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="wallet_number" class="form-label small fw-semibold">Wallet Phone Number</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" id="wallet_number" name="wallet_number"
                                                           value="{{ old('wallet_number', $instructor->wallet_number) }}"
                                                           placeholder="e.g. 01012345678"
                                                           class="form-control" maxlength="60">
                                                    <button type="button" class="btn btn-ma-outline" data-copy-target="#wallet_number">{{ __('messages.copy') }}</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 3. Telda (تيلدا) --}}
                                    <div class="border rounded-3 p-3 mb-3 bg-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="fw-bold small">
                                                <i class="bi bi-credit-card-2-front-fill text-navy me-1" aria-hidden="true"></i>3. Telda (تيلدا)
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="telda_enabled" name="telda_enabled" value="1"
                                                       {{ old('telda_enabled', $instructor->telda_enabled) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="telda_enabled">Active</label>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <label for="telda_username" class="form-label small fw-semibold">Telda Username (e.g. @username)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" id="telda_username" name="telda_username"
                                                           value="{{ old('telda_username', $instructor->formattedTeldaUsername()) }}"
                                                           placeholder="@username"
                                                           class="form-control @error('telda_username') is-invalid @enderror" maxlength="100">
                                                    <button type="button" class="btn btn-ma-outline" data-copy-target="#telda_username">{{ __('messages.copy') }}</button>
                                                </div>
                                                <div class="form-text">The <code>@</code> symbol is added automatically if omitted.</div>
                                                @error('telda_username') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="telda_qr" class="form-label small fw-semibold">Telda QR Image (Optional)</label>
                                                <input type="file" id="telda_qr" name="telda_qr" accept="image/png,image/jpeg,image/webp"
                                                       class="form-control form-control-sm @error('telda_qr') is-invalid @enderror">
                                                @error('telda_qr') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 4. Fawry (Coming Soon — Disabled) --}}
                                    <div class="border rounded-3 p-3 bg-body opacity-75 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div class="small">
                                            <i class="bi bi-shop me-1 text-muted" aria-hidden="true"></i>
                                            <strong class="text-muted">4. Fawry / فوري</strong>
                                            <span class="text-muted ms-1">— Automated Fawry reference codes will appear here once enabled.</span>
                                        </div>
                                        <span class="badge bg-black-badge">Coming Soon / قريباً</span>
                                    </div>
                                </div>
                            </div>

                            {{-- ================================================================ --}}
                            {{-- SECTION B: OUTSIDE EGYPT (لو أنت خارج مصر)                       --}}
                            {{-- ================================================================ --}}
                            <div class="col-12 mt-3">
                                <div class="border rounded-4 p-3 p-md-4" style="background-color: var(--ma-surface-subtle);">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                                        <div>
                                            <span class="badge bg-black-badge mb-1">Section B · لو أنت خارج مصر</span>
                                            <h3 class="h6 fw-bold mb-0">Outside Egypt Payment Methods</h3>
                                        </div>
                                        <span class="small text-muted">International options + Bank Transfer inquiry</span>
                                    </div>

                                    {{-- 1. PayPal --}}
                                    <div class="border rounded-3 p-3 mb-3 bg-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="fw-bold small">
                                                <i class="bi bi-paypal text-primary me-1" aria-hidden="true"></i>1. PayPal (باي بال)
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="paypal_active" name="paypal_active" value="1"
                                                       {{ old('paypal_active', $instructor->paypal_active) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="paypal_active">Active</label>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <label for="paypal_qr" class="form-label small fw-semibold">PayPal QR Image (Optional)</label>
                                                <input type="file" id="paypal_qr" name="paypal_qr" accept="image/png,image/jpeg,image/webp"
                                                       class="form-control form-control-sm @error('paypal_qr') is-invalid @enderror">
                                                @error('paypal_qr') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="paypal_link_or_email" class="form-label small fw-semibold">PayPal.me Link or Email</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" id="paypal_link_or_email" name="paypal_link_or_email"
                                                           value="{{ old('paypal_link_or_email', $instructor->paypal_link_or_email) }}"
                                                           placeholder="e.g. paypal.me/mashacademy or email@domain.com"
                                                           class="form-control" maxlength="255">
                                                    <button type="button" class="btn btn-ma-outline" data-copy-target="#paypal_link_or_email">{{ __('messages.copy') }}</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 2. Binance Pay --}}
                                    <div class="border rounded-3 p-3 mb-3 bg-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="fw-bold small">
                                                <i class="bi bi-currency-bitcoin text-warning me-1" aria-hidden="true"></i>2. Binance Pay (بينانس باي)
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="binance_active" name="binance_active" value="1"
                                                       {{ old('binance_active', $instructor->binance_active) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="binance_active">Active</label>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <label for="binance_qr" class="form-label small fw-semibold">Binance Pay QR Image (Optional)</label>
                                                <input type="file" id="binance_qr" name="binance_qr" accept="image/png,image/jpeg,image/webp"
                                                       class="form-control form-control-sm @error('binance_qr') is-invalid @enderror">
                                                @error('binance_qr') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="binance_pay_id" class="form-label small fw-semibold">Binance Pay ID / USDT Address</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" id="binance_pay_id" name="binance_pay_id"
                                                           value="{{ old('binance_pay_id', $instructor->binance_pay_id) }}"
                                                           placeholder="e.g. 542198763 or USDT (TRC20) address"
                                                           class="form-control" maxlength="255">
                                                    <button type="button" class="btn btn-ma-outline" data-copy-target="#binance_pay_id">{{ __('messages.copy') }}</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 3. Bank Transfer / Alternative Contact Note --}}
                                    <div class="border rounded-3 p-3 bg-body">
                                        <div class="fw-bold small mb-2">
                                            <i class="bi bi-bank text-navy me-1" aria-hidden="true"></i>3. Bank Transfer / Alternative Contact Note (تحويل بنكي / تواصل بديل)
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-12">
                                                <label for="outside_egypt_contact_phone" class="form-label small fw-semibold">Direct WhatsApp Contact Number (for IBAN / SWIFT Bank Details)</label>
                                                <input type="tel" id="outside_egypt_contact_phone" name="outside_egypt_contact_phone"
                                                       value="{{ old('outside_egypt_contact_phone', $instructor->outside_egypt_contact_phone) }}"
                                                       placeholder="e.g. +201012345678"
                                                       class="form-control form-control-sm" maxlength="40">
                                                <div class="form-text">Powers the 1-click WhatsApp button beneath Outside Egypt checkout options.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="outside_egypt_bank_contact_en" class="form-label small fw-semibold">Bank Contact Note (English — Optional Override)</label>
                                                <textarea id="outside_egypt_bank_contact_en" name="outside_egypt_bank_contact_en" rows="3" maxlength="1000"
                                                          placeholder="If none of these methods are available for you, contact us on [Number] to receive the Bank Account Details (IBAN/SWIFT) for direct transfer."
                                                          class="form-control form-control-sm">{{ old('outside_egypt_bank_contact_en', $instructor->outside_egypt_bank_contact_en) }}</textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="outside_egypt_bank_contact_ar" class="form-label small fw-semibold">Bank Contact Note (Arabic — نص بديل اختياري)</label>
                                                <textarea id="outside_egypt_bank_contact_ar" name="outside_egypt_bank_contact_ar" dir="rtl" rows="3" maxlength="1000"
                                                          placeholder="لو مش متاح ليك الدفع عبر باي بال أو بينانس، تواصل معانا على رقم [الرقم] لاستلام بيانات الحساب البنكي للتحويل."
                                                          class="form-control form-control-sm">{{ old('outside_egypt_bank_contact_ar', $instructor->outside_egypt_bank_contact_ar) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button type="submit" class="btn btn-ma-primary px-4">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ __('messages.save_changes') }}
                            </button>
                            <a href="{{ route('home') }}#meet-our-instructors" target="_blank" rel="noopener noreferrer" class="btn btn-ma-outline">
                                <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Preview on Home Page
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Live Preview & Uploaded Payment QR Management Sidebar --}}
        <div class="col-lg-4">
            <div class="card ma-card mb-4">
                <div class="card-header bg-transparent py-3">
                    <h2 class="h6 fw-bold mb-0">Profile Card Preview</h2>
                </div>
                <div class="card-body text-center p-4">
                    @if ($instructor->avatarUrl())
                        <img src="{{ $instructor->avatarUrl() }}" alt="{{ $instructor->name }}"
                             class="rounded-circle object-fit-cover border shadow-sm mb-3"
                             style="width: 104px; height: 104px;">
                    @else
                        <div class="rounded-circle bg-navy text-white d-inline-flex align-items-center justify-content-center fw-bold fs-2 mb-3"
                             style="width: 104px; height: 104px;">
                            {{ strtoupper(mb_substr($instructor->name, 0, 1)) }}
                        </div>
                    @endif

                    <h3 class="h5 fw-bold mb-1">{{ $instructor->name }}</h3>
                    <div class="small fw-semibold text-primary mb-2">
                        {{ $instructor->localizedInstructorTitle() }}
                    </div>
                    <p class="small text-muted mb-3">
                        {{ $instructor->localizedInstructorBio() ?: 'Add a short bio so students can learn about your background.' }}
                    </p>

                    <div class="d-flex justify-content-center gap-2 flex-wrap mb-3">
                        <span class="badge bg-navy">{{ $coursesCount }} Courses Created</span>
                        @if ($instructor->portfolio_url)
                            <a href="{{ $instructor->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-ma-primary btn-sm">
                                <i class="bi bi-globe2 me-1" aria-hidden="true"></i>{{ __('messages.view_portfolio') }}
                            </a>
                        @endif
                    </div>

                    @if ($instructor->avatar_path)
                        <form method="POST" action="{{ route('admin.instructor-profile.avatar.destroy') }}"
                              onsubmit="return confirm('Remove your current profile photo?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove Photo
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Uploaded Payment QR Codes Summary --}}
            <div class="card ma-card">
                <div class="card-header bg-transparent py-3">
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-qr-code me-1" aria-hidden="true"></i>Active Payment QR Codes
                    </h2>
                </div>
                <div class="card-body p-3 d-flex flex-column gap-3">
                    @php
                        $qrCards = [
                            ['key' => 'instapay', 'label' => 'InstaPay', 'url' => $instructor->instapayQrUrl(), 'active' => $instructor->instapay_active ?? true, 'sub' => $instructor->instapay_handle_or_link ?: $instructor->instapay_note],
                            ['key' => 'wallet', 'label' => 'Vodafone Cash / E-Wallet', 'url' => $instructor->walletQrUrl(), 'active' => (bool) $instructor->wallet_active, 'sub' => $instructor->wallet_number],
                            ['key' => 'telda', 'label' => 'Telda', 'url' => $instructor->teldaQrUrl(), 'active' => (bool) $instructor->telda_enabled, 'sub' => $instructor->formattedTeldaUsername()],
                            ['key' => 'paypal', 'label' => 'PayPal', 'url' => $instructor->paypalQrUrl(), 'active' => (bool) $instructor->paypal_active, 'sub' => $instructor->paypal_link_or_email],
                            ['key' => 'binance', 'label' => 'Binance Pay', 'url' => $instructor->binanceQrUrl(), 'active' => (bool) $instructor->binance_active, 'sub' => $instructor->binance_pay_id],
                        ];
                    @endphp
                    @foreach ($qrCards as $card)
                        <div class="border rounded-3 p-3 text-center" style="background-color: var(--ma-surface-subtle);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold">{{ $card['label'] }}</span>
                                <span class="badge {{ $card['active'] ? 'bg-success' : 'bg-secondary' }}">{{ $card['active'] ? 'Active' : 'Inactive' }}</span>
                            </div>
                            @if ($card['url'])
                                <div class="p-2 bg-white rounded border d-inline-block mb-2">
                                    <img src="{{ $card['url'] }}" alt="{{ $card['label'] }} QR" class="img-fluid" style="max-height: 140px;">
                                </div>
                                @if ($card['sub'])
                                    <div class="small text-muted text-break mb-2">{{ $card['sub'] }}</div>
                                @endif
                                <form method="POST" action="{{ route('admin.instructor-profile.payment-qr.destroy', $card['key']) }}"
                                      onsubmit="return confirm('Remove this {{ $card['label'] }} QR image?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                        <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove QR
                                    </button>
                                </form>
                            @else
                                <div class="small text-muted">
                                    {{ $card['sub'] ?: 'No QR uploaded yet' }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
