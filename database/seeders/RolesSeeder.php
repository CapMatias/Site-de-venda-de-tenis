<?php

namespace Database\Seeders;

use App\Support\AdminPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(AdminPermissions::LABELS) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findOrCreate(AdminPermissions::ADMIN_ROLE, 'web')->syncPermissions(array_keys(AdminPermissions::LABELS));
        foreach (AdminPermissions::ROLES as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }
    }
}
