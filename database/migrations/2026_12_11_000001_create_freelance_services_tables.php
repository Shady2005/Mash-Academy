<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 40)->default('web')->index();
                $table->string('icon_or_cover', 255)->nullable();
                $table->string('title_en');
                $table->string('title_ar')->nullable();
                $table->text('description_en');
                $table->text('description_ar')->nullable();
                $table->json('deliverables_json')->nullable();
                $table->string('pricing_mode', 20)->default('fixed'); // fixed | from | quote
                $table->decimal('price_egp', 10, 2)->nullable();
                $table->unsignedSmallInteger('delivery_days')->default(7);
                $table->boolean('is_published')->default(true)->index();

                // Optional per-service payment overrides (falls back to provider profile payment settings)
                $table->string('instapay_handle', 255)->nullable();
                $table->string('instapay_qr_path', 255)->nullable();
                $table->string('telda_username', 100)->nullable();
                $table->string('telda_qr_path', 255)->nullable();
                $table->string('wallet_number', 60)->nullable();
                $table->string('wallet_qr_path', 255)->nullable();
                $table->string('paypal_link', 255)->nullable();
                $table->string('paypal_qr_path', 255)->nullable();
                $table->string('binance_pay_id', 255)->nullable();
                $table->string('binance_qr_path', 255)->nullable();
                $table->string('whatsapp_number', 40)->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'is_published']);
            });
        }

        if (! Schema::hasTable('service_orders')) {
            Schema::create('service_orders', function (Blueprint $table): void {
                $table->id();
                $table->string('order_code', 24)->unique();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
                $table->text('project_details');
                $table->string('reference_links', 500)->nullable();
                $table->date('deadline_date')->nullable();
                $table->string('sender_contact', 120)->nullable();
                $table->string('payment_method', 32)->default('instapay'); // instapay | telda | e_wallet | paypal | binance | custom_quote
                $table->foreignId('promo_code_id')->nullable()->constrained('promo_codes')->nullOnDelete();
                $table->string('promo_code_snapshot', 64)->nullable();
                $table->decimal('original_amount', 10, 2)->default(0);
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('final_amount', 10, 2)->default(0);
                $table->string('screenshot_path', 255)->nullable();
                $table->string('status', 32)->default('pending_verification')->index(); // pending_verification | in_progress | under_review | completed | rejected
                $table->text('admin_notes')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['provider_id', 'status']);
                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_orders');
        Schema::dropIfExists('services');
    }
};
