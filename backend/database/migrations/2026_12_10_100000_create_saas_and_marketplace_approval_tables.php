<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Subscription Plans (Free, Pro, dst.)
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->decimal('price_yearly', 12, 2)->default(0);
            $table->unsignedInteger('max_rooms')->nullable(); // null = unlimited
            $table->unsignedInteger('max_properties')->nullable(); // null = unlimited
            $table->boolean('has_financial_reports')->default(false);
            $table->boolean('has_accounting')->default(false);
            $table->boolean('has_export')->default(false);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Owner Subscriptions
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('status', 30)->default('active')->index(); // active, expired, cancelled, suspended
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        // 3. Owner Upgrade Requests (disetujui Master Admin)
        Schema::create('subscription_upgrade_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('current_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('requested_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('billing_cycle', 20)->default('monthly'); // monthly, yearly
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('payment_reference', 150)->nullable();
            $table->text('payment_notes')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        // 4. SaaS Ownership & Marketplace Approval fields on properties
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('marketplace_status', 30)->default('draft')->after('is_active')->index(); // draft, pending, approved, rejected
            $table->timestamp('marketplace_submitted_at')->nullable()->after('marketplace_status');
            $table->timestamp('marketplace_reviewed_at')->nullable()->after('marketplace_submitted_at');
            $table->foreignId('marketplace_reviewed_by')->nullable()->after('marketplace_reviewed_at')->constrained('users')->nullOnDelete();
            $table->text('marketplace_rejection_reason')->nullable()->after('marketplace_reviewed_by');
        });

        // 5. Migrate existing super_admin users -> master_admin
        DB::table('users')
            ->where('role', 'super_admin')
            ->update(['role' => 'master_admin']);

        // 6. Backfill owner_id on existing properties from property_users pivot
        $ownerLinks = DB::table('property_users')
            ->where('role', 'owner')
            ->get();

        foreach ($ownerLinks as $link) {
            DB::table('properties')
                ->where('id', $link->property_id)
                ->whereNull('owner_id')
                ->update(['owner_id' => $link->user_id]);
        }

        // 7. Seed default Free & Pro plans right away so the system always has baseline plans
        $now = now();
        DB::table('subscription_plans')->insert([
            [
                'code' => 'free',
                'name' => 'Free',
                'description' => 'Cocok untuk pemilik kos pemula yang mengelola hingga 5 kamar.',
                'price_monthly' => 0,
                'price_yearly' => 0,
                'max_rooms' => 5,
                'max_properties' => 1,
                'has_financial_reports' => false,
                'has_accounting' => false,
                'has_export' => false,
                'features' => json_encode([
                    'Maksimal 5 kamar aktif',
                    'Maksimal 1 properti kos/guesthouse',
                    'KPI ringkas pada Dashboard Utama',
                    'Manajemen booking, tagihan & verifikasi pembayaran',
                    'Pengajuan tayang di Marketplace Publik (dengan izin Master Admin)',
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'pro',
                'name' => 'Pro',
                'description' => 'Solusi lengkap tanpa batas kamar untuk pengelolaan kos & guesthouse profesional.',
                'price_monthly' => 199000,
                'price_yearly' => 1990000,
                'max_rooms' => null,
                'max_properties' => null,
                'has_financial_reports' => true,
                'has_accounting' => true,
                'has_export' => true,
                'features' => json_encode([
                    'Kamar tanpa batas (Unlimited)',
                    'Multi-properti tanpa batas',
                    'Dashboard Keuangan & Analitik lengkap',
                    'Laporan Pendapatan, Pengeluaran, Arus Kas, Piutang & Laba Rugi',
                    'Modul Akuntansi Double-Entry, COA, Jurnal & Neraca',
                    'Ekspor laporan CSV/Excel & prioritas verifikasi Marketplace',
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', 'master_admin')
            ->update(['role' => 'super_admin']);

        Schema::table('properties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropConstrainedForeignId('marketplace_reviewed_by');
            $table->dropColumn([
                'marketplace_status',
                'marketplace_submitted_at',
                'marketplace_reviewed_at',
                'marketplace_rejection_reason',
            ]);
        });

        Schema::dropIfExists('subscription_upgrade_requests');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};
