<?php

namespace Tests\Feature\Payments;

use App\Enums\UserRole;
use App\Models\AcademySetting;
use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\Enrollment;
use App\Models\PaymentRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegionalPaymentMethodsTest extends TestCase
{
    use RefreshDatabase;

    private User $sa1;

    private User $teacher;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->sa1 = User::query()->where('role', UserRole::SuperAdmin1->value)->firstOrFail();
        $this->teacher = User::query()->where('role', UserRole::Teacher->value)->firstOrFail();
        $this->student = User::factory()->student()->create();
        $this->course = Course::query()->where('created_by', $this->sa1->id)->published()->firstOrFail();
    }

    private function fakePng(string $name = 'qr.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_instructor_configures_inside_and_outside_egypt_payment_methods_and_checkout_displays_them(): void
    {
        Storage::fake('public');

        // Instructor configures all Inside Egypt + Outside Egypt methods & bank contact note
        $this->actingAs($this->sa1)
            ->put(route('admin.instructor-profile.update'), [
                'name' => $this->sa1->name,
                'payment_toggles_present' => '1',
                'instapay_active' => '1',
                'instapay_handle_or_link' => 'shady@instapay',
                'instapay_qr' => $this->fakePng('instapay.png'),
                'wallet_active' => '1',
                'wallet_number' => '01099887766',
                'wallet_qr' => $this->fakePng('wallet.png'),
                'paypal_active' => '1',
                'paypal_link_or_email' => 'paypal.me/mashacademy',
                'paypal_qr' => $this->fakePng('paypal.png'),
                'binance_active' => '1',
                'binance_pay_id' => '542198763',
                'binance_qr' => $this->fakePng('binance.png'),
                'outside_egypt_contact_phone' => '+201012345678',
                'outside_egypt_bank_contact_en' => 'Contact +201012345678 for direct IBAN/SWIFT bank transfer details.',
                'outside_egypt_bank_contact_ar' => 'تواصل على +201012345678 لاستلام بيانات التحويل البنكي.',
            ])
            ->assertRedirect(route('admin.instructor-profile.edit'));

        $this->sa1->refresh();
        $this->assertTrue($this->sa1->instapay_active);
        $this->assertTrue($this->sa1->wallet_active);
        $this->assertTrue($this->sa1->paypal_active);
        $this->assertTrue($this->sa1->binance_active);
        $this->assertSame('01099887766', $this->sa1->wallet_number);
        $this->assertSame('paypal.me/mashacademy', $this->sa1->paypal_link_or_email);
        $this->assertSame('542198763', $this->sa1->binance_pay_id);
        $this->assertNotNull($this->sa1->wallet_qr_path);
        $this->assertNotNull($this->sa1->paypal_qr_path);
        $this->assertNotNull($this->sa1->binance_qr_path);

        // Course Checkout displays Inside Egypt, Outside Egypt, Fawry Coming Soon, Copyable IDs, and WhatsApp bank button
        $this->actingAs($this->student)
            ->get(route('student.courses.subscribe', $this->course))
            ->assertOk()
            ->assertSee('Inside Egypt')
            ->assertSee('Outside Egypt')
            ->assertSee('InstaPay')
            ->assertSee('Vodafone Cash / E-Wallet')
            ->assertSee('Fawry — Coming Soon')
            ->assertSee('PayPal')
            ->assertSee('Binance Pay')
            ->assertSee('shady@instapay')
            ->assertSee('01099887766')
            ->assertSee('paypal.me/mashacademy')
            ->assertSee('542198763')
            ->assertSee('Contact +201012345678 for direct IBAN/SWIFT bank transfer details.')
            ->assertSee('https://wa.me/201012345678?text=', false);

        // Package Checkout displays the same structured sections
        $package = new CoursePackage([
            'title' => 'Master Bundle',
            'slug' => 'master-bundle',
            'description' => 'Full bundle',
            'price' => 2500,
            'currency' => 'EGP',
            'is_published' => true,
        ]);
        $package->created_by = $this->sa1->id;
        $package->save();
        $package->courses()->sync([$this->course->id]);

        $this->actingAs($this->student)
            ->get(route('student.packages.subscribe', $package))
            ->assertOk()
            ->assertSee('Inside Egypt')
            ->assertSee('Outside Egypt')
            ->assertSee('Fawry — Coming Soon')
            ->assertSee('https://wa.me/201012345678?text=', false);

        // Paid Consultation Checkout also displays Inside & Outside Egypt methods
        AcademySetting::setMany([
            'enable_consultations' => '1',
            'consultation_pricing_mode' => 'paid',
            'consultation_price' => '400',
        ]);

        $this->actingAs($this->student)
            ->get(route('consultations.index'))
            ->assertOk()
            ->assertSee('Inside Egypt')
            ->assertSee('Outside Egypt')
            ->assertSee('Fawry — Coming Soon');

        // Instructor can delete a specific QR image (e.g., paypal)
        $this->actingAs($this->sa1)
            ->delete(route('admin.instructor-profile.payment-qr.destroy', 'paypal'))
            ->assertRedirect(route('admin.instructor-profile.edit'));

        $this->assertNull($this->sa1->fresh()->paypal_qr_path);
    }

    public function test_payment_method_is_logged_across_methods_and_displayed_in_payments_inbox_and_enrollments(): void
    {
        Storage::fake('local');

        // 1. Course checkout via PayPal (accepting PayPal email in sender field)
        $this->actingAs($this->student)
            ->post(route('student.courses.subscribe.store', $this->course), [
                'payment_method' => PaymentRequest::METHOD_PAYPAL,
                'phone' => 'student.intl@paypal.com',
                'screenshot' => $this->fakePng('paypal-proof.png'),
            ])
            ->assertRedirect(route('student.payments.index'));

        $paypalReq = PaymentRequest::query()->latest('id')->firstOrFail();
        $this->assertSame(PaymentRequest::METHOD_PAYPAL, $paypalReq->payment_method);
        $this->assertSame('student.intl@paypal.com', $paypalReq->phone);

        // Super Admin Payments Inbox shows the PayPal payment method badge
        $this->actingAs($this->sa1)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('PayPal');

        // Approve & link enrollment -> Admin Enrollments displays the PayPal payment method badge!
        $this->actingAs($this->sa1)
            ->post(route('admin.payments.approve', $paypalReq), ['admin_note' => 'Verified PayPal transfer'])
            ->assertRedirect();

        $enrollment = new Enrollment([
            'duration_value' => 3,
            'duration_unit' => 'months',
            'starts_at' => now(),
            'expires_at' => now()->addMonths(3),
            'status' => Enrollment::STATUS_ACTIVE,
        ]);
        $enrollment->user_id = $this->student->id;
        $enrollment->course_id = $this->course->id;
        $enrollment->payment_request_id = $paypalReq->id;
        $enrollment->created_by = $this->sa1->id;
        $enrollment->save();

        $this->actingAs($this->sa1)
            ->get(route('admin.enrollments.index'))
            ->assertOk()
            ->assertSee('PayPal');

        // 2. Second student submits via Vodafone Cash / E-Wallet and Binance Pay on another course
        $student2 = User::factory()->student()->create();
        $course2 = new Course([
            'title' => 'Global Laravel Course',
            'slug' => 'global-laravel-course',
            'description' => 'Full course',
            'price' => 1200,
            'currency' => 'EGP',
            'is_published' => true,
        ]);
        $course2->created_by = $this->teacher->id;
        $course2->save();

        $this->actingAs($student2)
            ->post(route('student.courses.subscribe.store', $course2), [
                'payment_method' => PaymentRequest::METHOD_E_WALLET,
                'phone' => '01011223344',
                'screenshot' => $this->fakePng('vfcash.png'),
            ])
            ->assertRedirect(route('student.payments.index'));

        $walletReq = PaymentRequest::query()->latest('id')->firstOrFail();
        $this->assertSame(PaymentRequest::METHOD_E_WALLET, $walletReq->payment_method);

        // 3. Student 2 submits a Paid Consultation via Binance Pay
        AcademySetting::setMany([
            'enable_consultations' => '1',
            'consultation_pricing_mode' => 'paid',
            'consultation_price' => '300',
        ]);

        $this->actingAs($student2)
            ->post(route('consultations.store'), [
                'instructor_id' => $this->sa1->id,
                'preferred_date' => now()->addDays(2)->toDateString(),
                'preferred_time' => '19:00',
                'topic' => 'International Career Mentoring',
                'payment_method' => PaymentRequest::METHOD_BINANCE,
                'phone' => 'BINANCE-ID-998877',
                'screenshot' => $this->fakePng('binance-proof.png'),
            ])
            ->assertRedirect(route('consultations.index'));

        $binanceReq = PaymentRequest::query()->latest('id')->firstOrFail();
        $this->assertSame(PaymentRequest::METHOD_BINANCE, $binanceReq->payment_method);

        // Payments Inbox displays Vodafone Cash / E-Wallet, PayPal, and Binance Pay badges
        $this->actingAs($this->sa1)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('Vodafone Cash / E-Wallet')
            ->assertSee('Binance Pay')
            ->assertSee('PayPal');
    }

    public function test_telda_payment_method_configuration_checkout_display_and_submission_tracking(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        // 1. Default state: Telda is disabled -> not shown on checkout
        $this->assertFalse((bool) $this->sa1->telda_enabled);
        $this->actingAs($this->student)
            ->get(route('student.courses.subscribe', $this->course))
            ->assertOk()
            ->assertDontSee('data-payment-method-btn="telda"', false);

        // 2. Instructor enables Telda & enters username without '@' -> auto-prefixed with '@'
        $this->actingAs($this->sa1)
            ->put(route('admin.instructor-profile.update'), [
                'name' => $this->sa1->name,
                'payment_toggles_present' => '1',
                'instapay_active' => '1',
                'telda_enabled' => '1',
                'telda_username' => 'shady_mash',
                'telda_qr' => $this->fakePng('telda-qr.png'),
            ])
            ->assertRedirect(route('admin.instructor-profile.edit'));

        $this->sa1->refresh();
        $this->assertTrue($this->sa1->telda_enabled);
        $this->assertSame('@shady_mash', $this->sa1->telda_username);
        $this->assertNotNull($this->sa1->telda_qr_path);

        // 3. Checkout displays Telda inside Inside Egypt section with @username, Copy button & instructions
        $this->actingAs($this->student)
            ->get(route('student.courses.subscribe', $this->course))
            ->assertOk()
            ->assertSee('data-payment-method-btn="telda"', false)
            ->assertSee('Telda')
            ->assertSee('@shady_mash')
            ->assertSee('Transfer the amount via Telda to the username above, then upload the transfer screenshot below.');

        // 4. Student submits payment using Telda handle -> stored with payment_method = 'telda'
        $this->actingAs($this->student)
            ->post(route('student.courses.subscribe.store', $this->course), [
                'payment_method' => PaymentRequest::METHOD_TELDA,
                'phone' => '@student_telda',
                'screenshot' => $this->fakePng('telda-proof.png'),
            ])
            ->assertRedirect(route('student.payments.index'));

        $teldaReq = PaymentRequest::query()->latest('id')->firstOrFail();
        $this->assertSame(PaymentRequest::METHOD_TELDA, $teldaReq->payment_method);
        $this->assertSame('@student_telda', $teldaReq->phone);

        // 5. Payments Inbox & Enrollments both display the Telda badge
        $this->actingAs($this->sa1)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('Telda');

        $enrollment = new Enrollment([
            'duration_value' => 3,
            'duration_unit' => 'months',
            'starts_at' => now(),
            'expires_at' => now()->addMonths(3),
            'status' => Enrollment::STATUS_ACTIVE,
        ]);
        $enrollment->user_id = $this->student->id;
        $enrollment->course_id = $this->course->id;
        $enrollment->payment_request_id = $teldaReq->id;
        $enrollment->created_by = $this->sa1->id;
        $enrollment->save();

        $this->actingAs($this->sa1)
            ->get(route('admin.enrollments.index'))
            ->assertOk()
            ->assertSee('Telda');

        // 6. Instructor can remove optional Telda QR
        $this->actingAs($this->sa1)
            ->delete(route('admin.instructor-profile.payment-qr.destroy', 'telda'))
            ->assertRedirect(route('admin.instructor-profile.edit'));

        $this->assertNull($this->sa1->fresh()->telda_qr_path);
    }
}
