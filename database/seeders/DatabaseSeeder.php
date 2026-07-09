<?php

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\GeneralSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        GeneralSetting::current();

        $designations = ['Professor', 'Associate Professor', 'Assistant Professor', 'Senior Lecturer', 'Lecturer', 'Demonstrator'];
        foreach ($designations as $index => $name) {
            Designation::query()->firstOrCreate(['name' => $name], ['sort_order' => $index + 1, 'status' => 'active']);
        }

        $permissionMap = [
            'Dashboard' => ['dashboard_view'],
            'Teacher' => ['teacher_view', 'teacher_add', 'teacher_update', 'teacher_delete'],
            'Designation' => ['designation_view', 'designation_add', 'designation_update', 'designation_delete'],
            'Session' => ['session_view', 'session_add', 'session_update', 'session_delete'],
            'Settings' => ['setting_view', 'setting_update'],
            'Role' => ['role_view', 'role_add', 'role_update', 'role_delete'],
            'Permission' => ['permission_view', 'permission_add', 'permission_update', 'permission_delete'],
            'File' => ['file_view', 'file_add', 'file_update', 'file_delete'],
        ];

        foreach ($permissionMap as $group => $permissions) {
            foreach ($permissions as $permission) {
                Permission::query()->firstOrCreate(
                    ['name' => $permission, 'guard_name' => 'web'],
                    ['group_name' => $group]
                );
            }
        }

        $superAdminRole = Role::query()->firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdminRole->syncPermissions(Permission::query()->pluck('id')->all());

        $user = User::query()->firstOrCreate(
            ['email' => 'admin@pioneerdental.edu'],
            [
                'name' => 'Super Admin',
                'password' => 'password',
                'user_type' => 'admin',
                'status' => 'active',
                'max_file_upload_capacity_mb' => 100,
            ]
        );
        $user->assignRole($superAdminRole);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
