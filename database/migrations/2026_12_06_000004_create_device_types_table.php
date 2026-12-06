<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('category', 40)->default('other'); // pc, printer, ups, scanner, monitor, network, other
            $table->string('icon', 60)->nullable();
            $table->boolean('has_battery')->default(false);
            $table->unsignedInteger('maintenance_interval_days')->default(90);
            $table->string('interval_type', 30)->default('Triwulanan');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_types');
    }
};
