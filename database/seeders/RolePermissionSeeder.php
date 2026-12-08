<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Starterpack dasar
            ['name' => 'view_dashboard', 'display_name' => 'Lihat Dashboard', 'description' => 'Melihat halaman dashboard'],
            ['name' => 'manage_users', 'display_name' => 'Kelola Pengguna', 'description' => 'Mengelola akun pengguna sistem'],
            ['name' => 'manage_roles', 'display_name' => 'Kelola Role', 'description' => 'Mengelola role dan permission'],
            ['name' => 'manage_organization_types', 'display_name' => 'Kelola Tipe Organisasi', 'description' => 'Mengelola tipe organisasi'],
            ['name' => 'manage_organization_units', 'display_name' => 'Kelola Unit Organisasi', 'description' => 'Mengelola unit organisasi'],
            ['name' => 'view_activity_logs', 'display_name' => 'Lihat Audit Log', 'description' => 'Melihat riwayat aktivitas sistem'],

            // Master data
            ['name' => 'master.view', 'display_name' => 'Lihat Master Data', 'description' => 'Melihat lokasi, karyawan, dan jenis perangkat'],
            ['name' => 'master.manage', 'display_name' => 'Kelola Master Data', 'description' => 'Mengelola lokasi, karyawan, dan jenis perangkat'],

            // Aset
            ['name' => 'asset.view', 'display_name' => 'Lihat Aset', 'description' => 'Melihat daftar dan detail aset'],
            ['name' => 'asset.detail', 'display_name' => 'Detail Aset', 'description' => 'Melihat detail aset'],
            ['name' => 'asset.mine', 'display_name' => 'Lihat Aset Saya', 'description' => 'Melihat aset yang ditugaskan kepada pengguna'],
            ['name' => 'asset.create', 'display_name' => 'Tambah Aset', 'description' => 'Menambah aset baru'],
            ['name' => 'asset.update', 'display_name' => 'Ubah Aset', 'description' => 'Mengubah data aset'],
            ['name' => 'asset.delete', 'display_name' => 'Hapus Aset', 'description' => 'Menghapus aset'],
            ['name' => 'asset.export', 'display_name' => 'Ekspor Aset', 'description' => 'Mengekspor data aset'],
            ['name' => 'asset.import', 'display_name' => 'Impor Aset', 'description' => 'Mengimpor data aset'],

            // Maintenance
            ['name' => 'maintenance.view', 'display_name' => 'Lihat Maintenance', 'description' => 'Melihat daftar dan detail maintenance'],
            ['name' => 'maintenance.create', 'display_name' => 'Buat Maintenance', 'description' => 'Membuat record maintenance'],
            ['name' => 'maintenance.update', 'display_name' => 'Ubah Maintenance', 'description' => 'Mengubah record maintenance'],
            ['name' => 'maintenance.delete', 'display_name' => 'Hapus Maintenance', 'description' => 'Menghapus record maintenance'],
            ['name' => 'maintenance.approve', 'display_name' => 'Setujui Maintenance', 'description' => 'Menyetujui maintenance yang membutuhkan approval'],
            ['name' => 'maintenance.edit_completed', 'display_name' => 'Ubah Maintenance Selesai', 'description' => 'Mengubah maintenance yang sudah selesai'],

            // Template field dinamis
            ['name' => 'maintenance_template.manage', 'display_name' => 'Kelola Template Maintenance', 'description' => 'Mengelola grup, field, checklist, dan threshold'],

            // Plan (rencana maintenance)
            ['name' => 'plan.view', 'display_name' => 'Lihat Plan', 'description' => 'Melihat plan maintenance'],
            ['name' => 'plan.manage', 'display_name' => 'Kelola Plan', 'description' => 'Membuat dan mengubah plan maintenance'],
            ['name' => 'plan.target', 'display_name' => 'Atur Target Maintenance', 'description' => 'Menetapkan target jumlah maintenance bulanan'],
            ['name' => 'plan.assign', 'display_name' => 'Assign Plan', 'description' => 'Membuat plan dari Master Aset'],
            ['name' => 'plan.cancel', 'display_name' => 'Batalkan Plan', 'description' => 'Membatalkan plan maintenance'],

            // Tindak lanjut
            ['name' => 'followup.view', 'display_name' => 'Lihat Tindak Lanjut', 'description' => 'Melihat tindak lanjut'],
            ['name' => 'followup.manage', 'display_name' => 'Kelola Tindak Lanjut', 'description' => 'Membuat dan mengubah tindak lanjut'],

            // Perbaikan
            ['name' => 'repair.view', 'display_name' => 'Lihat Perbaikan', 'description' => 'Melihat catatan perbaikan'],
            ['name' => 'repair.manage', 'display_name' => 'Kelola Perbaikan', 'description' => 'Mencatat perbaikan aset'],

            // Laporan
            ['name' => 'report.view', 'display_name' => 'Lihat Laporan', 'description' => 'Melihat laporan'],
            ['name' => 'report.export', 'display_name' => 'Ekspor Laporan', 'description' => 'Mengekspor laporan PDF/Excel/CSV'],

            // Administrasi
            ['name' => 'settings.manage', 'display_name' => 'Kelola Pengaturan', 'description' => 'Mengelola pengaturan sistem'],
            ['name' => 'audit.view', 'display_name' => 'Lihat Audit', 'description' => 'Melihat audit log'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission['name']], $permission);
        }

        $roles = [
            'ADMIN' => [
                'display_name' => 'Administrator',
                'description' => 'Akses penuh ke seluruh sistem',
            ],
            'MANAGER_IT' => [
                'display_name' => 'Manager IT',
                'description' => 'Melihat seluruh data, menyetujui maintenance, dan mengelola laporan',
            ],
            'IT_STAFF' => [
                'display_name' => 'Staff IT',
                'description' => 'Mengelola aset, maintenance, jadwal, dan tindak lanjut',
            ],
            'STAFF' => [
                'display_name' => 'Staff',
                'description' => 'Akses dasar untuk staf (lihat data)',
            ],
        ];

        foreach ($roles as $name => $attributes) {
            Role::updateOrCreate(['name' => $name], $attributes + ['is_active' => true]);
        }

        $all = Permission::pluck('id')->all();

        $manager = Permission::whereIn('name', [
            'view_dashboard', 'master.view', 'asset.view', 'asset.detail', 'asset.mine', 'asset.export',
            'maintenance.view', 'maintenance.approve',
            'plan.view', 'plan.target', 'followup.view', 'followup.manage',
            'repair.view', 'repair.manage', 'report.view', 'report.export',
            'audit.view', 'view_activity_logs',
        ])->pluck('id')->all();

        $staff = Permission::whereIn('name', [
            'view_dashboard', 'master.view', 'master.manage',
            'asset.view', 'asset.detail', 'asset.mine', 'asset.create', 'asset.update', 'asset.export', 'asset.import',
            'maintenance.view', 'maintenance.create', 'maintenance.update',
            'plan.view', 'plan.manage', 'plan.assign', 'plan.cancel',
            'followup.view', 'followup.manage',
            'repair.view', 'repair.manage',
            'report.view', 'report.export',
        ])->pluck('id')->all();

        $basicStaff = Permission::whereIn('name', [
            'view_dashboard', 'master.view', 'asset.view', 'asset.detail', 'asset.mine', 'maintenance.view',
            'plan.view', 'followup.view', 'repair.view', 'report.view',
        ])->pluck('id')->all();

        Role::where('name', 'ADMIN')->first()->permissions()->sync($all);
        Role::where('name', 'MANAGER_IT')->first()->permissions()->sync($manager);
        Role::where('name', 'IT_STAFF')->first()->permissions()->sync($staff);
        Role::where('name', 'STAFF')->first()->permissions()->sync($basicStaff);

        // Bersihkan role bawaan starterpack yang tidak dipakai.
        $legacy = Role::whereIn('name', ['admin', 'user'])->get();
        foreach ($legacy as $role) {
            if ($role->users()->count() === 0) {
                DB::table('role_permission')->where('role_id', $role->id)->delete();
                $role->delete();
            }
        }
    }
}
