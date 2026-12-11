<?php

namespace Tests\Feature\Modules;

use App\Models\AcademySetting;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FreelanceServicesHubTest extends TestCase
{
    use RefreshDatabase;

    private function fakePng(string $name = 'proof.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    public function test_only_super_admins_can_customize_services_brand_name_and_logo(): void
    {
        Storage::fake('public');

        $super1 = User::factory()->superAdmin1()->create();
        $super2 = User::factory()->superAdmin2()->create();
        $teacher = User::factory()->teacher()->create();
        $support = User::factory()->support()->create();
        $student = User::factory()->create();

        // Teacher & Support can view /admin/services, but Branding card is hidden and PUT /branding returns 403
        $this->actingAs($teacher)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertDontSee('Super Admin Only');

        $this->actingAs($teacher)
            ->put(route('admin.services.branding.update'), [
                'services_brand_name_en' => 'Hacked Brand',
            ])
            ->assertForbidden();

        $this->actingAs($support)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertDontSee('Super Admin Only');

        $this->actingAs($support)
            ->put(route('admin.services.branding.update'), [
                'services_brand_name_en' => 'Support Brand',
            ])
            ->assertForbidden();

        $this->actingAs($support)
            ->delete(route('admin.services.branding.logo.destroy'))
            ->assertForbidden();

        $this->actingAs($student)
            ->put(route('admin.services.branding.update'), [
                'services_brand_name_en' => 'Student Brand',
            ])
            ->assertForbidden();

        // Super Admin 1 can update Services Brand Name & Logo
        $this->actingAs($super1)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertSee('Super Admin Only')
            ->assertSee('ma-services-theme');

        $this->actingAs($super1)
            ->put(route('admin.services.branding.update'), [
                'services_brand_name_en' => 'Mash Studio',
                'services_brand_name_ar' => 'ماش ستوديو',
                'services_usd_rate' => '50',
                'services_logo' => $this->fakePng('studio-logo.png'),
            ])
            ->assertRedirect(route('admin.services.index'));

        $this->assertSame('Mash Studio', AcademySetting::getValue('services_brand_name_en'));
        $this->assertSame('ماش ستوديو', AcademySetting::getValue('services_brand_name_ar'));
        $logoPath = AcademySetting::getValue('services_logo_path');
        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);

        // Public /services displays the custom brand name & crimson theme + Academic/Services mode switcher
        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Mash Studio')
            ->assertSee('ma-services-theme')
            ->assertSee('Academic')
            ->assertSee('Services');

        // Super Admin 2 can also update branding and remove logo
        $this->actingAs($super2)
            ->delete(route('admin.services.branding.logo.destroy'))
            ->assertRedirect(route('admin.services.index'));

        $this->assertNull(AcademySetting::getValue('services_logo_path'));
    }

    public function test_all_four_staff_roles_can_create_services_with_own_payment_details_and_manage_own_orders(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $super1 = User::factory()->superAdmin1()->create(['name' => 'Shady Admin']);
        $super2 = User::factory()->superAdmin2()->create(['name' => 'Abdullah Admin']);
        $teacher = User::factory()->teacher()->create(['name' => 'Mariam Teacher']);
        $support = User::factory()->support()->create(['name' => 'Mohammed Support']);
        $client = User::factory()->create(['name' => 'Client User', 'phone' => '01012345678']);

        $staffList = [
            [$super1, 'web', 'Enterprise Web App', 'shady@instapay', '@shady_t'],
            [$super2, 'data', 'Database Architecture', 'abdullah@instapay', '@abdullah_t'],
            [$teacher, 'design', 'UI/UX Brand Design', 'mariam@instapay', '@mariam_t'],
            [$support, 'consult', 'Technical QA & Support Setup', 'mohammed@instapay', '@mohammed_t'],
        ];

        $createdServices = [];

        foreach ($staffList as [$staff, $cat, $title, $instapay, $telda]) {
            $this->actingAs($staff)
                ->post(route('admin.services.store'), [
                    'category' => $cat,
                    'title_en' => $title,
                    'title_ar' => "خدمة {$title}",
                    'description_en' => "Full end-to-end delivery for {$title} by {$staff->name}.",
                    'deliverables_en' => "Discovery & Plan\nImplementation\nFinal Handover",
                    'pricing_mode' => 'fixed',
                    'price_egp' => 2500,
                    'delivery_days' => 5,
                    'is_published' => '1',
                    'instapay_handle' => $instapay,
                    'instapay_qr' => $this->fakePng('instapay-qr.png'),
                    'telda_username' => $telda,
                    'wallet_number' => '01099887766',
                    'paypal_link' => 'https://paypal.me/mashservice',
                    'binance_pay_id' => '987654321',
                    'whatsapp_number' => '+201099887766',
                ])
                ->assertRedirect(route('admin.services.index'));

            $service = Service::query()->where('title_en', $title)->firstOrFail();
            $this->assertSame($staff->id, $service->user_id);
            $this->assertSame($telda, $service->telda_username);
            $this->assertNotNull($service->instapay_qr_path);
            Storage::disk('public')->assertExists($service->instapay_qr_path);
            $createdServices[$staff->role->value] = $service;
        }

        // Teacher cannot edit or delete Support's service (403), and Support cannot edit Teacher's service (403)
        $this->actingAs($teacher)
            ->get(route('admin.services.edit', $createdServices['support']))
            ->assertForbidden();

        $this->actingAs($support)
            ->delete(route('admin.services.destroy', $createdServices['teacher']))
            ->assertForbidden();

        // Client views service detail page (Inside Egypt + Outside Egypt + Fawry Coming Soon) and submits order via Telda
        $supportService = $createdServices['support'];
        $this->actingAs($client)
            ->get(route('services.show', $supportService))
            ->assertOk()
            ->assertSee($supportService->title_en)
            ->assertSee('@mohammed_t')
            ->assertSee('Fawry')
            ->assertSee('ma-services-theme');

        $this->actingAs($client)
            ->post(route('services.order.store', $supportService), [
                'project_details' => 'Need full QA audit and live support setup for our SaaS launch.',
                'reference_links' => 'https://example.com/spec',
                'deadline_date' => now()->addDays(10)->format('Y-m-d'),
                'payment_method' => 'telda',
                'phone' => '@client_telda',
                'screenshot' => $this->fakePng('telda-receipt.png'),
            ])
            ->assertRedirect(route('services.orders.index'));

        $order = ServiceOrder::query()->where('service_id', $supportService->id)->firstOrFail();
        $this->assertStringStartsWith('SV-', $order->order_code);
        $this->assertSame(ServiceOrder::STATUS_PENDING_VERIFICATION, $order->status);
        $this->assertSame('telda', $order->payment_method);
        $this->assertSame($support->id, $order->provider_id);
        $this->assertTrue($order->hasScreenshot());

        // Teacher cannot approve Support's order (403)
        $this->actingAs($teacher)
            ->post(route('admin.services.orders.approve', $order))
            ->assertForbidden();

        // Support (service owner) CAN view orders inbox, preview screenshot, approve order -> in_progress, and mark completed
        $this->assertGreaterThan(0, $support->notifications()->count());

        $this->actingAs($support)
            ->get(route('admin.services.orders.index'))
            ->assertOk()
            ->assertSee($order->order_code);

        $this->actingAs($support)
            ->get(route('admin.services.orders.screenshot', $order))
            ->assertOk();

        $this->actingAs($support)
            ->post(route('admin.services.orders.approve', $order), [
                'admin_notes' => 'Payment confirmed via Telda. Starting kickoff today!',
            ])
            ->assertRedirect(route('admin.services.orders.index'));

        $order->refresh();
        $this->assertSame(ServiceOrder::STATUS_IN_PROGRESS, $order->status);
        $this->assertNotNull($order->approved_at);

        // Client notified of approval
        $this->assertGreaterThan(0, $client->notifications()->count());

        // Support advances order to Under Review -> Completed
        $this->actingAs($support)
            ->patch(route('admin.services.orders.status', $order), [
                'status' => ServiceOrder::STATUS_UNDER_REVIEW,
                'admin_notes' => 'Draft delivered for your review.',
            ])
            ->assertRedirect(route('admin.services.orders.index'));

        $this->assertSame(ServiceOrder::STATUS_UNDER_REVIEW, $order->fresh()->status);

        $this->actingAs($support)
            ->patch(route('admin.services.orders.status', $order), [
                'status' => ServiceOrder::STATUS_COMPLETED,
                'admin_notes' => 'Final handoff complete.',
            ])
            ->assertRedirect(route('admin.services.orders.index'));

        $order->refresh();
        $this->assertSame(ServiceOrder::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);

        // Client sees completed order on /my-service-orders
        $this->actingAs($client)
            ->get(route('services.orders.index'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Completed')
            ->assertSee('Final handoff complete.');
    }

    public function test_client_promo_code_isolation_custom_quote_and_order_rejection(): void
    {
        Storage::fake('local');

        $super1 = User::factory()->superAdmin1()->create(['name' => 'Shady']);
        $teacher = User::factory()->teacher()->create(['name' => 'Mariam']);
        $client = User::factory()->create();

        $shadyService = Service::query()->forceCreate([
            'user_id' => $super1->id,
            'category' => 'web',
            'title_en' => 'Laravel SaaS MVP',
            'description_en' => 'Full Laravel MVP build with authentication and billing.',
            'pricing_mode' => Service::PRICING_FROM,
            'price_egp' => 4000,
            'delivery_days' => 14,
            'is_published' => true,
            'instapay_handle' => 'shady@instapay',
        ]);

        $quoteService = Service::query()->forceCreate([
            'user_id' => $teacher->id,
            'category' => 'consult',
            'title_en' => 'Custom Architecture Consultation',
            'description_en' => 'Tailored system architecture planning for your team.',
            'pricing_mode' => Service::PRICING_QUOTE,
            'price_egp' => null,
            'delivery_days' => 3,
            'is_published' => true,
        ]);

        $shadyPromo = PromoCode::query()->forceCreate([
            'code' => 'SHADY20',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'is_active' => true,
            'created_by' => $super1->id,
        ]);

        $mariamPromo = PromoCode::query()->forceCreate([
            'code' => 'MARIAM50',
            'discount_type' => 'percentage',
            'discount_value' => 50,
            'is_active' => true,
            'created_by' => $teacher->id,
        ]);

        // Cross-instructor promo fails (422) on Shady's service
        $this->actingAs($client)
            ->postJson(route('services.promo-check', $shadyService), ['code' => 'MARIAM50'])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        // Shady's own promo succeeds (200) on Shady's service (4000 - 20% = 3200)
        $this->actingAs($client)
            ->postJson(route('services.promo-check', $shadyService), ['code' => 'SHADY20'])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'original_price' => 4000,
                'discount_amount' => 800,
                'final_price' => 3200,
            ]);

        // Client places order using SHADY20
        $this->actingAs($client)
            ->post(route('services.order.store', $shadyService), [
                'project_details' => 'Building a multi-tenant SaaS dashboard with Laravel 12.',
                'payment_method' => 'instapay',
                'phone' => '01055554444',
                'promo_code' => 'SHADY20',
                'screenshot' => $this->fakePng('instapay.png'),
            ])
            ->assertRedirect(route('services.orders.index'));

        $order = ServiceOrder::query()->where('service_id', $shadyService->id)->firstOrFail();
        $this->assertEquals(3200.00, (float) $order->final_amount);
        $this->assertSame(1, $shadyPromo->fresh()->used_count);

        // Rejecting the order releases promo code usage count and notifies client
        $this->actingAs($super1)
            ->post(route('admin.services.orders.reject', $order), [
                'admin_notes' => 'Transfer screenshot was blurry; please resubmit.',
            ])
            ->assertRedirect(route('admin.services.orders.index'));

        $this->assertSame(ServiceOrder::STATUS_REJECTED, $order->fresh()->status);
        $this->assertSame(0, $shadyPromo->fresh()->used_count);

        // Custom Quote order succeeds WITHOUT transfer screenshot
        $this->actingAs($client)
            ->post(route('services.order.store', $quoteService), [
                'project_details' => 'Need a custom enterprise microservices roadmap for Q2.',
                'phone' => '+201011223344',
            ])
            ->assertRedirect(route('services.orders.index'));

        $quoteOrder = ServiceOrder::query()->where('service_id', $quoteService->id)->firstOrFail();
        $this->assertSame(ServiceOrder::METHOD_CUSTOM_QUOTE, $quoteOrder->payment_method);
        $this->assertNull($quoteOrder->screenshot_path);
        $this->assertEquals(0.00, (float) $quoteOrder->final_amount);

        // Category filtering works cleanly on public /services
        $this->get(route('services.index', ['category' => 'web']))
            ->assertOk()
            ->assertSee('Laravel SaaS MVP')
            ->assertDontSee('Custom Architecture Consultation');
    }
}
