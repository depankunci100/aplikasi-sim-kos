<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_types', function (Blueprint $table) {
            if (!Schema::hasColumn('room_types', 'base_price_quarterly')) {
                $table->decimal('base_price_quarterly', 14, 2)->default(0)->after('base_price_monthly');
            }
            if (!Schema::hasColumn('room_types', 'base_price_semiannual')) {
                $table->decimal('base_price_semiannual', 14, 2)->default(0)->after('base_price_quarterly');
            }
        });
    }

    public function down(): void
    {
        Schema::table('room_types', function (Blueprint $table) {
            $cols = array_filter(
                ['base_price_quarterly', 'base_price_semiannual'],
                fn ($c) => Schema::hasColumn('room_types', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
