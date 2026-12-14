<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('owner_roles')) {
            Schema::create('owner_roles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('slug', 120);
                $table->string('base_role', 30)->default('staff'); // manager, receptionist, staff
                $table->text('description')->nullable();
                $table->json('allowed_menus')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['owner_id', 'slug']);
            });
        }

        if (!Schema::hasColumn('users', 'owner_role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('owner_role_id')
                    ->nullable()
                    ->after('role')
                    ->constrained('owner_roles')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'owner_role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('owner_role_id');
            });
        }

        Schema::dropIfExists('owner_roles');
    }
};
