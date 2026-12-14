<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utility_tariffs', function (Blueprint $table) {
            if (!Schema::hasColumn('utility_tariffs', 'billing_scheme')) {
                $table->string('billing_scheme', 20)->default('postpaid')->after('utility_type'); // postpaid, prepaid
            }
        });
    }

    public function down(): void
    {
        Schema::table('utility_tariffs', function (Blueprint $table) {
            if (Schema::hasColumn('utility_tariffs', 'billing_scheme')) {
                $table->dropColumn('billing_scheme');
            }
        });
    }
};
