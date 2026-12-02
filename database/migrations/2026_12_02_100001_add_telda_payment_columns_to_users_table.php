<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'telda_enabled')) {
                $table->boolean('telda_enabled')->default(false)->after('wallet_active');
            }
            if (! Schema::hasColumn('users', 'telda_username')) {
                $table->string('telda_username', 100)->nullable()->after('telda_enabled');
            }
            if (! Schema::hasColumn('users', 'telda_qr_path')) {
                $table->string('telda_qr_path', 255)->nullable()->after('telda_username');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['telda_enabled', 'telda_username', 'telda_qr_path'],
                fn (string $c): bool => Schema::hasColumn('users', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
