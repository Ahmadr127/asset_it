<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            // Referensi ke db_user.users (lintas database, tanpa foreign key).
            $table->unsignedBigInteger('pic_user_id')->nullable()->index();
            $table->string('assignment_role', 30)->default('PENGGUNA_UTAMA');
            $table->foreignId('organization_unit_id')->nullable()->constrained('organization_units')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('room', 120)->nullable();
            $table->string('pic_name_snapshot', 150)->nullable();
            $table->string('pic_nip_snapshot', 50)->nullable();
            $table->string('organization_unit_snapshot', 150)->nullable();
            $table->string('location_snapshot', 255)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('Aktif');
            $table->boolean('is_current')->default(true);
            $table->string('reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asset_id', 'is_current']);
            $table->index(['pic_user_id', 'is_current']);
        });

        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('movement_type', 30);
            $table->string('from_value', 255)->nullable();
            $table->string('to_value', 255)->nullable();
            $table->timestamp('moved_at');
            $table->string('reason', 255)->nullable();
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['asset_id', 'moved_at']);
        });

        Schema::create('storage_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('storage_type', 10); // SSD, HDD
            $table->string('interface', 20)->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->decimal('capacity_gb', 10, 1)->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('installed_at')->nullable();
            $table->date('removed_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'is_active']);
            $table->index('serial_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_devices');
        Schema::dropIfExists('asset_movements');
        Schema::dropIfExists('asset_assignments');
    }
};
