<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_groups', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 20); // asset | maintenance
            $table->foreignId('device_type_id')->nullable()->constrained('device_types')->cascadeOnDelete();
            $table->string('category', 40)->nullable(); // pc, printer, ups, scanner...
            $table->string('code', 60);
            $table->string('name', 120);
            $table->string('icon', 60)->nullable();
            $table->boolean('is_repeatable')->default(false);
            $table->unsignedInteger('min_rows')->default(0);
            $table->unsignedInteger('max_rows')->default(1);
            $table->jsonb('condition')->nullable(); // {"asset_field":"has_battery","equals":true}
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['scope', 'device_type_id', 'category', 'is_active'], 'idx_field_groups_target');
            $table->index(['scope', 'code']);
        });

        Schema::create('field_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('field_groups')->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('label', 150);
            $table->string('input_type', 30)->default('text'); // number, text, textarea, select, radio, boolean, date, time
            $table->string('unit', 20)->nullable();
            $table->jsonb('options')->nullable();
            $table->decimal('min', 14, 4)->nullable();
            $table->decimal('max', 14, 4)->nullable();
            $table->decimal('step', 14, 4)->nullable();
            $table->boolean('required')->default(false);
            $table->boolean('required_on_complete')->default(false);
            $table->text('help_text')->nullable();
            $table->boolean('is_evaluable')->default(false);
            $table->string('evaluation_parameter', 60)->nullable();
            $table->string('threshold_code', 60)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['group_id', 'code']);
            $table->index(['is_evaluable', 'threshold_code']);
        });

        Schema::create('asset_value_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('field_groups')->cascadeOnDelete();
            $table->unsignedInteger('row_index')->default(0);
            $table->string('label', 150)->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'group_id', 'row_index'], 'idx_asset_value_sets');
        });

        Schema::create('asset_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('value_set_id')->constrained('asset_value_sets')->cascadeOnDelete();
            $table->foreignId('field_definition_id')->constrained('field_definitions')->cascadeOnDelete();
            $table->string('field_code', 60);
            $table->decimal('value_number', 18, 4)->nullable();
            $table->text('value_text')->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->jsonb('value_json')->nullable();
            $table->timestamps();

            $table->unique(['value_set_id', 'field_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_field_values');
        Schema::dropIfExists('asset_value_sets');
        Schema::dropIfExists('field_definitions');
        Schema::dropIfExists('field_groups');
    }
};
