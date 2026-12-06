<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        $admin = User::withTrashed()->firstOrNew(['username' => 'admin']);
        $admin->fill([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $admin->password = Hash::make(env('PM_ADMIN_PASSWORD', 'Admin123!'));
        $admin->deleted_at = null;
        $admin->save();
    }
}
