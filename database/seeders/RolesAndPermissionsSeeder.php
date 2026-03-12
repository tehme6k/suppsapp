<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the application's roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            'access admin',
            'manage users',
            'manage roles',
        ])->map(fn (string $name) => Permission::findOrCreate($name));

        $adminRole = Role::findOrCreate('admin');
        $userRole = Role::findOrCreate('user');

        $adminRole->syncPermissions($permissions);
        $userRole->syncPermissions([]);
    }
}
