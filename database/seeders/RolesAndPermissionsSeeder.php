<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use App\Enums\School;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RoleEnum::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        // Admin scopes: granted directly to a user alongside the 'admin' role.
        foreach (School::cases() as $school) {
            Permission::findOrCreate($school->permission(), 'web');
        }
    }
}
