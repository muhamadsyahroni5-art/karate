<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage-users',
            'manage-dojos',
            'manage-indicators',
            'manage-radar-profiles',
            'manage-athletes',
            'manage-assessments',
            'manage-training',
            'manage-alerts',
            'view-reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            UserRole::Admin->value => $permissions,
            UserRole::Coach->value => ['manage-athletes', 'manage-assessments', 'manage-training', 'manage-alerts', 'view-reports'],
            UserRole::Athlete->value => ['view-reports'],
            UserRole::Parent->value => ['view-reports'],
        ];

        foreach (UserRole::cases() as $role) {
            $model = Role::firstOrCreate(['name' => $role->value, 'guard_name' => 'web']);
            $model->syncPermissions($rolePermissions[$role->value] ?? []);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
