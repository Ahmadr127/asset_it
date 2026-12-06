<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Throwable;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            PmTemplateSeeder::class,
            PmDemoSeeder::class,
        ]);

        $adminRole = Role::where('name', 'ADMIN')->first();

        // Autentikasi memakai kredensial db_user; di sini hanya menyiapkan
        // profil akses (role & status) dan menautkannya lewat db_user_id.
        $directoryUser = $this->adminDirectoryUser();

        $admin = User::withTrashed()->firstOrNew([
            'username' => $directoryUser->username ?? 'admin',
        ]);

        $admin->fill([
            'db_user_id' => $directoryUser->id ?? null,
            'name' => $directoryUser->nama_lengkap ?? 'Administrator',
            'email' => $directoryUser->email ?? 'admin@example.com',
            'nik' => $directoryUser->nip ?? null,
            'role_id' => $adminRole->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // Salinan hash db_user agar login tetap dapat diverifikasi saat db_user down.
        if (! empty($directoryUser->password)) {
            $admin->password = $directoryUser->password;
        } elseif (! $admin->exists) {
            $admin->password = Hash::make(env('PM_ADMIN_PASSWORD', 'rsazra'));
        }

        $admin->deleted_at = null;
        $admin->save();

        $this->command?->info(
            $directoryUser
                ? 'Admin ditautkan ke db_user #'.$directoryUser->id.' ('.$directoryUser->username.').'
                : 'db_user tidak tersedia; akun admin lokal memakai PM_ADMIN_PASSWORD.'
        );
    }

    private function adminDirectoryUser(): ?object
    {
        try {
            return app(DbUserService::class)->findForLogin('admin');
        } catch (Throwable) {
            return null;
        }
    }
}
