<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utility_readings', function (Blueprint $table) {
            if (!Schema::hasColumn('utility_readings', 'expense_id')) {
                $table->foreignId('expense_id')->nullable()->after('invoice_id')->constrained('expenses')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('utility_readings', function (Blueprint $table) {
            if (Schema::hasColumn('utility_readings', 'expense_id')) {
                $table->dropConstrainedForeignId('expense_id');
            }
        });
    }
};
