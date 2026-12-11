<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('subscription_upgrade_requests', 'payment_proof_path')) {
            Schema::table('subscription_upgrade_requests', function (Blueprint $table) {
                $table->string('payment_proof_path', 255)->nullable()->after('payment_reference');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('subscription_upgrade_requests', 'payment_proof_path')) {
            Schema::table('subscription_upgrade_requests', function (Blueprint $table) {
                $table->dropColumn('payment_proof_path');
            });
        }
    }
};
