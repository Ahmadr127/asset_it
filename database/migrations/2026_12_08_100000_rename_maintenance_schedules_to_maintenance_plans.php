<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rename konsep "schedule" menjadi "plan" secara menyeluruh.
 *
 * - tabel   : maintenance_schedules      -> maintenance_plans
 * - kolom   : scheduled_date             -> planned_date
 *             maintenance_records.schedule_id -> plan_id
 * - permission: schedule.*               -> plan.*
 *
 * Data lama TIDAK dihapus/diubah isinya; hanya nama objek yang diganti.
 * Nama constraint/index/sequence ikut dirapikan khusus PostgreSQL agar tidak
 * tertinggal sebagai `maintenance_schedules_*`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('maintenance_schedules', 'maintenance_plans');

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->renameColumn('scheduled_date', 'planned_date');
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->renameColumn('schedule_id', 'plan_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            $this->renamePostgresObjects();
        }

        $this->renamePermissions();
    }

    public function down(): void
    {
        $this->revertPermissions();

        if (DB::getDriverName() === 'pgsql') {
            $this->revertPostgresObjects();
        }

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->renameColumn('plan_id', 'schedule_id');
        });

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->renameColumn('planned_date', 'scheduled_date');
        });

        Schema::rename('maintenance_plans', 'maintenance_schedules');
    }

    /**
     * Rapikan nama constraint, index, dan sequence PostgreSQL.
     */
    private function renamePostgresObjects(): void
    {
        $constraints = [
            'maintenance_schedules_pkey' => 'maintenance_plans_pkey',
            'maintenance_schedules_asset_id_foreign' => 'maintenance_plans_asset_id_foreign',
            'maintenance_schedules_created_by_foreign' => 'maintenance_plans_created_by_foreign',
            'maintenance_schedules_updated_by_foreign' => 'maintenance_plans_updated_by_foreign',
            'maintenance_schedules_maintenance_record_id_foreign' => 'maintenance_plans_maintenance_record_id_foreign',
            'maintenance_records_schedule_id_foreign' => 'maintenance_records_plan_id_foreign',
        ];

        foreach ($constraints as $old => $new) {
            if ($this->constraintExists($old) && ! $this->constraintExists($new)) {
                $table = str_starts_with($old, 'maintenance_records') ? 'maintenance_records' : 'maintenance_plans';
                DB::statement("ALTER TABLE {$table} RENAME CONSTRAINT {$old} TO {$new}");
            }
        }

        $indexes = [
            'maintenance_schedules_asset_id_status_index' => 'maintenance_plans_asset_id_status_index',
            'maintenance_schedules_scheduled_date_status_index' => 'maintenance_plans_planned_date_status_index',
        ];

        foreach ($indexes as $old => $new) {
            if ($this->indexExists($old) && ! $this->indexExists($new)) {
                DB::statement("ALTER INDEX {$old} RENAME TO {$new}");
            }
        }

        if ($this->sequenceExists('maintenance_schedules_id_seq') && ! $this->sequenceExists('maintenance_plans_id_seq')) {
            DB::statement('ALTER SEQUENCE maintenance_schedules_id_seq RENAME TO maintenance_plans_id_seq');
        }
    }

    private function revertPostgresObjects(): void
    {
        $constraints = [
            'maintenance_plans_pkey' => 'maintenance_schedules_pkey',
            'maintenance_plans_asset_id_foreign' => 'maintenance_schedules_asset_id_foreign',
            'maintenance_plans_created_by_foreign' => 'maintenance_schedules_created_by_foreign',
            'maintenance_plans_updated_by_foreign' => 'maintenance_schedules_updated_by_foreign',
            'maintenance_plans_maintenance_record_id_foreign' => 'maintenance_schedules_maintenance_record_id_foreign',
            'maintenance_records_plan_id_foreign' => 'maintenance_records_schedule_id_foreign',
        ];

        foreach ($constraints as $old => $new) {
            if ($this->constraintExists($old) && ! $this->constraintExists($new)) {
                $table = str_starts_with($old, 'maintenance_records') ? 'maintenance_records' : 'maintenance_plans';
                DB::statement("ALTER TABLE {$table} RENAME CONSTRAINT {$old} TO {$new}");
            }
        }

        $indexes = [
            'maintenance_plans_asset_id_status_index' => 'maintenance_schedules_asset_id_status_index',
            'maintenance_plans_planned_date_status_index' => 'maintenance_schedules_scheduled_date_status_index',
        ];

        foreach ($indexes as $old => $new) {
            if ($this->indexExists($old) && ! $this->indexExists($new)) {
                DB::statement("ALTER INDEX {$old} RENAME TO {$new}");
            }
        }

        if ($this->sequenceExists('maintenance_plans_id_seq') && ! $this->sequenceExists('maintenance_schedules_id_seq')) {
            DB::statement('ALTER SEQUENCE maintenance_plans_id_seq RENAME TO maintenance_schedules_id_seq');
        }
    }

    private function constraintExists(string $name): bool
    {
        return DB::table('pg_constraint')->where('conname', $name)->exists();
    }

    private function indexExists(string $name): bool
    {
        return DB::table('pg_indexes')->where('indexname', $name)->exists();
    }

    private function sequenceExists(string $name): bool
    {
        return DB::table('pg_sequences')->where('sequencename', $name)->exists();
    }

    /**
     * Pindahkan permission `schedule.*` menjadi `plan.*` tanpa menghilangkan
     * akses role yang sudah ada (relasi role_permission memakai permission_id,
     * jadi cukup ganti `name`).
     */
    private function renamePermissions(): void
    {
        $map = [
            'schedule.view' => ['plan.view', 'Lihat Plan', 'Melihat plan maintenance'],
            'schedule.manage' => ['plan.manage', 'Kelola Plan', 'Membuat dan mengubah plan maintenance'],
            'schedule.target' => ['plan.target', 'Atur Target Maintenance', 'Menetapkan target jumlah maintenance bulanan'],
            'schedule.assign' => ['plan.assign', 'Assign Plan', 'Membuat plan dari Master Aset'],
            'schedule.cancel' => ['plan.cancel', 'Batalkan Plan', 'Membatalkan plan maintenance'],
        ];

        foreach ($map as $old => [$new, $display, $description]) {
            DB::table('permissions')
                ->where('name', $old)
                ->update([
                    'name' => $new,
                    'display_name' => $display,
                    'description' => $description,
                    'updated_at' => now(),
                ]);
        }
    }

    private function revertPermissions(): void
    {
        $map = [
            'plan.view' => ['schedule.view', 'Lihat Jadwal', 'Melihat jadwal maintenance'],
            'plan.manage' => ['schedule.manage', 'Kelola Jadwal', 'Membuat dan mengubah jadwal maintenance'],
            'plan.target' => ['schedule.target', 'Atur Target Maintenance', 'Menetapkan target jumlah maintenance bulanan'],
            'plan.assign' => ['schedule.assign', 'Assign Jadwal', 'Membuat jadwal dari Master Aset'],
            'plan.cancel' => ['schedule.cancel', 'Batalkan Jadwal', 'Membatalkan jadwal maintenance'],
        ];

        foreach ($map as $old => [$new, $display, $description]) {
            DB::table('permissions')
                ->where('name', $old)
                ->update([
                    'name' => $new,
                    'display_name' => $display,
                    'description' => $description,
                    'updated_at' => now(),
                ]);
        }
    }
};
