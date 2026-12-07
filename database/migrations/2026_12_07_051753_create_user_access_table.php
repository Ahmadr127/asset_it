<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_access', function (Blueprint $table) {
            $table->unsignedBigInteger('db_user_id')->primary();
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained('organization_units')->nullOnDelete();
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('locked_until')->nullable();
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'db_user_id')) {
            \Illuminate\Support\Facades\DB::statement("
                INSERT INTO user_access (db_user_id, role_id, organization_unit_id, password, is_active, locked_until, failed_attempts, last_login_at, created_at, updated_at)
                SELECT db_user_id, role_id, organization_unit_id, password, COALESCE(is_active,true), locked_until, COALESCE(failed_attempts,0), last_login_at, created_at, updated_at
                FROM users
                WHERE db_user_id IS NOT NULL
                ON CONFLICT (db_user_id) DO NOTHING
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_access');
    }
};