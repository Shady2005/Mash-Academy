<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'instapay_handle_or_link')) {
                $table->string('instapay_handle_or_link', 255)->nullable()->after('instapay_note');
            }
            if (! Schema::hasColumn('users', 'instapay_active')) {
                $table->boolean('instapay_active')->default(true)->after('instapay_handle_or_link');
            }
            if (! Schema::hasColumn('users', 'wallet_qr_path')) {
                $table->string('wallet_qr_path', 255)->nullable()->after('instapay_active');
            }
            if (! Schema::hasColumn('users', 'wallet_number')) {
                $table->string('wallet_number', 60)->nullable()->after('wallet_qr_path');
            }
            if (! Schema::hasColumn('users', 'wallet_active')) {
                $table->boolean('wallet_active')->default(false)->after('wallet_number');
            }
            if (! Schema::hasColumn('users', 'paypal_qr_path')) {
                $table->string('paypal_qr_path', 255)->nullable()->after('wallet_active');
            }
            if (! Schema::hasColumn('users', 'paypal_link_or_email')) {
                $table->string('paypal_link_or_email', 255)->nullable()->after('paypal_qr_path');
            }
            if (! Schema::hasColumn('users', 'paypal_active')) {
                $table->boolean('paypal_active')->default(false)->after('paypal_link_or_email');
            }
            if (! Schema::hasColumn('users', 'binance_qr_path')) {
                $table->string('binance_qr_path', 255)->nullable()->after('paypal_active');
            }
            if (! Schema::hasColumn('users', 'binance_pay_id')) {
                $table->string('binance_pay_id', 255)->nullable()->after('binance_qr_path');
            }
            if (! Schema::hasColumn('users', 'binance_active')) {
                $table->boolean('binance_active')->default(false)->after('binance_pay_id');
            }
            if (! Schema::hasColumn('users', 'outside_egypt_contact_phone')) {
                $table->string('outside_egypt_contact_phone', 40)->nullable()->after('binance_active');
            }
            if (! Schema::hasColumn('users', 'outside_egypt_bank_contact_en')) {
                $table->text('outside_egypt_bank_contact_en')->nullable()->after('outside_egypt_contact_phone');
            }
            if (! Schema::hasColumn('users', 'outside_egypt_bank_contact_ar')) {
                $table->text('outside_egypt_bank_contact_ar')->nullable()->after('outside_egypt_bank_contact_en');
            }
        });

        Schema::table('payment_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('payment_requests', 'payment_method')) {
                $table->string('payment_method', 32)->default('instapay')->after('currency')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('payment_requests', 'payment_method')) {
                $table->dropIndex(['payment_method']);
                $table->dropColumn('payment_method');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $cols = [
                'instapay_handle_or_link',
                'instapay_active',
                'wallet_qr_path',
                'wallet_number',
                'wallet_active',
                'paypal_qr_path',
                'paypal_link_or_email',
                'paypal_active',
                'binance_qr_path',
                'binance_pay_id',
                'binance_active',
                'outside_egypt_contact_phone',
                'outside_egypt_bank_contact_en',
                'outside_egypt_bank_contact_ar',
            ];
            $existing = array_values(array_filter($cols, fn (string $c): bool => Schema::hasColumn('users', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
