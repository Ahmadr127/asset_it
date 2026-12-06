<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->nullable()->unique();
            $table->string('asset_code', 50)->nullable()->unique();
            $table->string('inventory_number', 60)->nullable()->unique();
            $table->string('asset_name', 255)->nullable();
            $table->string('asset_type', 255)->nullable();
            $table->string('asset_number', 255)->nullable();
            $table->string('po', 255)->nullable();
            $table->string('hostname', 100)->nullable();
            $table->foreignId('device_type_id')->constrained('device_types')->restrictOnDelete();
            $table->string('brand', 80)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('vendor', 255)->nullable();
            $table->string('processor', 150)->nullable();
            $table->decimal('ram_gb', 6, 1)->nullable();
            $table->string('storage_summary', 200)->nullable();
            $table->string('gpu', 150)->nullable();
            $table->string('operating_system', 120)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->date('purchase_date')->nullable();
            $table->string('warranty_status', 30)->default('Tidak Diketahui');
            $table->date('warranty_until')->nullable();
            $table->string('physical_condition', 30)->nullable();
            $table->string('asset_status', 30)->default('Aktif');
            $table->boolean('has_battery')->default(false);
            $table->unsignedInteger('maintenance_interval_days')->nullable();
            $table->decimal('nilai_awal', 15, 2)->nullable();
            $table->date('efektif_mulai')->nullable();
            $table->unsignedSmallInteger('taksiran_umur')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('harus_dicek_fisik')->default(false);
            $table->jsonb('attributes')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('pic_user_id')->nullable()->index();
            $table->string('pic_name', 255)->nullable();
            $table->string('pic_nip', 50)->nullable();
            $table->string('unit_name', 255)->nullable();
            $table->string('location_label', 255)->nullable();
            $table->string('condition_label', 100)->nullable();
            $table->timestamp('source_updated_at')->nullable();

            $table->foreignId('current_organization_unit_id')->nullable()->constrained('organization_units')->nullOnDelete();
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('current_health_status', 30)->default('BELUM_DIEVALUASI');
            $table->date('last_maintenance_date')->nullable();
            $table->date('next_maintenance_date')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('hostname');
            $table->index('serial_number');
            $table->index('asset_status');
            $table->index('current_health_status');
            $table->index('next_maintenance_date');
            $table->index('current_organization_unit_id');
            $table->index('location_id');
            $table->index('pic_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
