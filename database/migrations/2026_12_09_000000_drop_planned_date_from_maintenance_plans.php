<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus kolom `planned_date` dari `maintenance_plans`.
 *
 * Tanggal plan kini memakai `created_at` (saat plan dibuat). Untuk plan yang
 * sudah terealisasi, tanggal acuan tetap `maintenance_date` dari record
 * (lihat `MaintenancePlan::referenceDate()`).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index lama memuat `planned_date`. PostgreSQL tidak bisa menghapus
        // kolom selama masih ada index yang memakainya, jadi index dibuang
        // lebih dulu. Nama index berbeda antara PostgreSQL (sudah di-rename
        // oleh migrasi rename 2026-12-08) dan SQLite (nama lama tetap), jadi
        // index dicari berdasarkan kolom yang dicakup, bukan namanya.
        foreach ($this->indexesCoveringPlannedDate() as $name) {
            Schema::table('maintenance_plans', function (Blueprint $table) use ($name) {
                $table->dropIndex($name);
            });
        }

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->dropColumn('planned_date');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->date('planned_date')->nullable()->after('asset_id');
        });

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->index(['planned_date', 'status']);
        });
    }

    /**
     * @return array<int, string>
     */
    private function indexesCoveringPlannedDate(): array
    {
        return collect(Schema::getIndexes('maintenance_plans'))
            ->filter(fn (array $index) => in_array('planned_date', $index['columns'] ?? [], true))
            ->pluck('name')
            ->all();
    }
};
