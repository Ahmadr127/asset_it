<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->foreignId('technician_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('interval_type', 30)->nullable();
            $table->string('status', 30)->default('Terjadwal');
            $table->string('source', 30)->default('MANUAL');
            $table->unsignedBigInteger('maintenance_record_id')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scheduled_date', 'status']);
            $table->index(['asset_id', 'status']);
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->string('maintenance_no', 30)->unique();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->date('maintenance_date');
            $table->time('check_time')->nullable();
            $table->foreignId('technician_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('Draft');

            // Snapshot identitas
            $table->string('asset_code_snapshot', 50);
            $table->string('hostname_snapshot', 100)->nullable();
            $table->string('device_type_snapshot', 80)->nullable();
            $table->string('brand_model_snapshot', 200)->nullable();
            $table->string('pic_name_snapshot', 150)->nullable();
            $table->string('pic_nip_snapshot', 50)->nullable();
            $table->string('organization_unit_snapshot', 150)->nullable();
            $table->string('location_snapshot', 255)->nullable();
            $table->string('room_snapshot', 120)->nullable();

            $table->string('physical_condition', 30)->nullable();
            $table->string('final_condition', 30)->nullable();
            $table->text('user_complaint')->nullable();
            $table->text('findings')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('actions_taken')->nullable();
            $table->text('recommendation')->nullable();
            $table->text('spare_parts_needed')->nullable();
            $table->string('follow_up_status', 40)->nullable();
            $table->string('follow_up_pic', 150)->nullable();
            $table->date('follow_up_target_date')->nullable();
            $table->date('next_maintenance_date')->nullable();

            $table->string('evaluated_status', 30)->default('BELUM_DIEVALUASI');
            $table->jsonb('evaluation_data')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->string('approval_status', 30)->default('Tidak Diperlukan');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approval_notes', 500)->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asset_id', 'maintenance_date']);
            $table->index('maintenance_date');
            $table->index('status');
            $table->index('evaluated_status');
        });

        Schema::create('maintenance_value_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_record_id')->constrained('maintenance_records')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('field_groups')->cascadeOnDelete();
            $table->unsignedInteger('row_index')->default(0);
            $table->string('label', 150)->nullable();
            $table->string('ref_type', 30)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->timestamps();

            $table->index(['maintenance_record_id', 'group_id', 'row_index'], 'idx_maint_value_sets');
        });

        Schema::create('maintenance_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('value_set_id')->constrained('maintenance_value_sets')->cascadeOnDelete();
            $table->foreignId('field_definition_id')->constrained('field_definitions')->cascadeOnDelete();
            $table->string('field_code', 60);
            $table->decimal('value_number', 18, 4)->nullable();
            $table->text('value_text')->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->jsonb('value_json')->nullable();
            $table->string('evaluated_level', 30)->nullable();
            $table->timestamps();

            $table->unique(['value_set_id', 'field_code']);
            $table->index('field_code');
        });

        Schema::create('maintenance_checklist_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_type_id')->nullable()->constrained('device_types')->cascadeOnDelete();
            $table->string('category', 40)->nullable();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['device_type_id', 'category', 'is_active'], 'idx_checklist_target');
        });

        Schema::create('maintenance_checklist_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_record_id')->constrained('maintenance_records')->cascadeOnDelete();
            $table->foreignId('checklist_definition_id')->nullable()->constrained('maintenance_checklist_definitions')->nullOnDelete();
            $table->string('checklist_code', 60);
            $table->string('checklist_name', 150);
            $table->string('status', 40)->nullable();
            $table->string('notes', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['maintenance_record_id', 'checklist_code'], 'uq_maint_checklist');
        });

        Schema::create('maintenance_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_record_id')->constrained('maintenance_records')->cascadeOnDelete();
            $table->string('category', 40)->default('DOKUMEN');
            $table->string('original_name', 255);
            $table->string('stored_path', 255);
            $table->string('mime_type', 80);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('maintenance_schedules', function (Blueprint $table) {
            $table->foreign('maintenance_record_id')
                ->references('id')->on('maintenance_records')->nullOnDelete();
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->foreign('schedule_id')
                ->references('id')->on('maintenance_schedules')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_attachments');
        Schema::dropIfExists('maintenance_checklist_results');
        Schema::dropIfExists('maintenance_checklist_definitions');
        Schema::dropIfExists('maintenance_field_values');
        Schema::dropIfExists('maintenance_value_sets');
        Schema::dropIfExists('maintenance_records');
        Schema::dropIfExists('maintenance_schedules');
    }
};
