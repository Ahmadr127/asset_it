<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * pm-it lama memisahkan ambang batas storage per tipe media
 * (`SSD_TEMP`, `HDD_TEMP`, `SSD_HEALTH`, `HDD_HEALTH`). Pada skema baru,
 * pembeda itu disimpan eksplisit di kolom `storage_type` agar satu grup
 * field "Media Penyimpanan" (multi-baris) tetap dapat dievaluasi benar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hardware_thresholds', function (Blueprint $table) {
            $table->string('storage_type', 20)->nullable()->after('interface');
            $table->index(['threshold_code', 'storage_type'], 'idx_threshold_storage');
        });
    }

    public function down(): void
    {
        Schema::table('hardware_thresholds', function (Blueprint $table) {
            $table->dropIndex('idx_threshold_storage');
            $table->dropColumn('storage_type');
        });
    }
};
