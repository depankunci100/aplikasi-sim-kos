<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utility_meters', function (Blueprint $table) {
            if (!Schema::hasColumn('utility_meters', 'billing_scheme')) {
                $table->string('billing_scheme', 20)->default('postpaid')->after('meter_type'); // postpaid, prepaid
            }
            if (!Schema::hasColumn('utility_meters', 'power_capacity')) {
                $table->string('power_capacity', 30)->nullable()->after('billing_scheme'); // e.g. 900 VA, 1300 VA
            }
        });

        Schema::table('utility_readings', function (Blueprint $table) {
            if (!Schema::hasColumn('utility_readings', 'is_prepaid_token')) {
                $table->boolean('is_prepaid_token')->default(false)->after('utility_type');
            }
            if (!Schema::hasColumn('utility_readings', 'token_amount')) {
                $table->decimal('token_amount', 15, 2)->nullable()->after('is_prepaid_token');
            }
            if (!Schema::hasColumn('utility_readings', 'admin_fee')) {
                $table->decimal('admin_fee', 15, 2)->default(0)->after('token_amount');
            }
            if (!Schema::hasColumn('utility_readings', 'kwh_added')) {
                $table->decimal('kwh_added', 10, 2)->nullable()->after('admin_fee');
            }
            if (!Schema::hasColumn('utility_readings', 'remaining_kwh')) {
                $table->decimal('remaining_kwh', 10, 2)->nullable()->after('kwh_added');
            }
            if (!Schema::hasColumn('utility_readings', 'token_code')) {
                $table->string('token_code', 64)->nullable()->after('remaining_kwh');
            }
            if (!Schema::hasColumn('utility_readings', 'token_payer')) {
                $table->string('token_payer', 30)->nullable()->after('token_code'); // tenant_billed, owner_operational, tenant_self
            }
        });
    }

    public function down(): void
    {
        Schema::table('utility_readings', function (Blueprint $table) {
            $cols = ['is_prepaid_token', 'token_amount', 'admin_fee', 'kwh_added', 'remaining_kwh', 'token_code', 'token_payer'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('utility_readings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('utility_meters', function (Blueprint $table) {
            foreach (['billing_scheme', 'power_capacity'] as $col) {
                if (Schema::hasColumn('utility_meters', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
