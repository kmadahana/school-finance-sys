<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * The four login-capable roles. (Teachers, cooks, etc. are payees with NO login
     * and live in a separate staff table — added in a later phase.)
     */
    public const ROLES = ['admin', 'principal', 'deputy_principal', 'bursar'];

    public function run(): void
    {
        // Spatie caches roles/permissions; clear it so freshly seeded roles resolve.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        // One starter admin so the system is usable on first boot. Credentials come
        // from .env (ADMIN_EMAIL / ADMIN_PASSWORD) — change them, don't ship defaults.
        $admin = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@mwangaza.ac.ke')],
            [
                'name' => 'System Administrator',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $admin->syncRoles(['admin']);
    }
}
