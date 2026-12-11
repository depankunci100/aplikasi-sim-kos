<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('subscription_plans', 'price_semiannual')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->decimal('price_semiannual', 12, 2)->default(0)->after('price_monthly');
            });
        }

        // Update paket Pro ke tarif baru: Bulanan 20K, 6 Bulan 100K, Tahunan 200K
        DB::table('subscription_plans')
            ->where('code', 'pro')
            ->update([
                'price_monthly' => 20000,
                'price_semiannual' => 100000,
                'price_yearly' => 200000,
                'updated_at' => now(),
            ]);

        DB::table('subscription_plans')
            ->where('code', 'free')
            ->update([
                'price_semiannual' => 0,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('subscription_plans', 'price_semiannual')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->dropColumn('price_semiannual');
            });
        }
    }
};
