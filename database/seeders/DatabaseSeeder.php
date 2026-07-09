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
            'College Year' => ['year_view', 'year_add', 'year_update', 'year_delete'],
            'Class' => ['class_view', 'class_add', 'class_update', 'class_delete'],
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

        $fileCategories = [
            ['name' => 'Lecture Notes', 'color' => '1', 'description' => 'Classroom notes and topic-wise handouts'],
            ['name' => 'Question Bank', 'color' => '2', 'description' => 'Previous year and model question papers'],
            ['name' => 'Syllabus', 'color' => '3', 'description' => 'Official curriculum and course outlines'],
            ['name' => 'Assignments', 'color' => '4', 'description' => 'Assignment files and submission instructions'],
            ['name' => 'Video Lectures', 'color' => '5', 'description' => 'Recorded classes and demonstration videos'],
            ['name' => 'Others', 'color' => '6', 'description' => 'Miscellaneous and uncategorized files'],
        ];

        foreach ($fileCategories as $category) {
            \App\Models\FileCategory::query()->firstOrCreate(
                ['name' => $category['name']],
                ['color' => $category['color'], 'description' => $category['description'], 'status' => 'active']
            );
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
                'max_file_upload_capacity_mb' => null,
            ]
        );
        $user->assignRole($superAdminRole);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
