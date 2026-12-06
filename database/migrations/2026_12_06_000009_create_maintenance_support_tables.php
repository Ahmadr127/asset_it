<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hardware_thresholds', function (Blueprint $table) {
            $table->id();
            $table->string('threshold_code', 60);
            $table->foreignId('device_type_id')->nullable()->constrained('device_types')->cascadeOnDelete();
            $table->string('category', 40)->nullable();
            $table->string('interface', 30)->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('model_pattern', 120)->nullable();
            $table->decimal('warning_value', 14, 4)->nullable();
            $table->decimal('critical_value', 14, 4)->nullable();
            $table->string('direction', 10)->default('ABOVE'); // ABOVE | BELOW
            $table->string('reference', 150)->nullable();
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['threshold_code', 'device_type_id']);
        });

        Schema::create('follow_up_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('maintenance_record_id')->nullable()->constrained('maintenance_records')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('Sedang');
            $table->string('status', 30)->default('Terbuka');
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pic_name', 150)->nullable();
            $table->date('target_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('resolution')->nullable();
            $table->boolean('is_auto_generated')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'priority']);
            $table->index('target_date');
            $table->index('asset_id');
        });

        Schema::create('repair_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('maintenance_record_id')->nullable()->constrained('maintenance_records')->nullOnDelete();
            $table->foreignId('follow_up_id')->nullable()->constrained('follow_up_actions')->nullOnDelete();
            $table->date('repair_date');
            $table->string('repair_type', 40)->default('Perbaikan');
            $table->string('component', 150)->nullable();
            $table->string('old_part', 150)->nullable();
            $table->string('new_part', 150)->nullable();
            $table->string('new_part_serial', 100)->nullable();
            $table->decimal('cost', 14, 2)->nullable();
            $table->string('vendor', 150)->nullable();
            $table->foreignId('technician_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asset_id', 'repair_date']);
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 80)->unique();
            $table->text('setting_value')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('seq_key', 60)->unique();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('repair_records');
        Schema::dropIfExists('follow_up_actions');
        Schema::dropIfExists('hardware_thresholds');
    }
};
