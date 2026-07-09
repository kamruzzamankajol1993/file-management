<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicFile;
use App\Models\CollegeSession;
use App\Models\CollegeYear;
use App\Models\Designation;
use App\Models\FileCategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $query = trim((string) $request->input('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json([
                'query' => $query,
                'results' => [],
                'message' => 'Type at least 2 characters to search.',
            ]);
        }

        $results = collect();

        $this->searchQuickPages($results, $query, $user);
        $this->searchFiles($results, $query, $user);
        $this->searchFileCategories($results, $query, $user);
        $this->searchAcademicStructure($results, $query, $user);
        $this->searchUserManagement($results, $query, $user);
        $this->searchSettings($results, $query, $user);

        return response()->json([
            'query' => $query,
            'results' => $results->take(16)->values(),
            'count' => $results->count(),
        ]);
    }

    private function searchQuickPages(Collection $results, string $query, $user): void
    {
        $pages = [
            ['title' => 'Dashboard', 'keywords' => 'dashboard home overview stats', 'route' => 'dashboard', 'permission' => 'dashboard_view', 'icon' => 'bi-grid-1x2-fill', 'type' => 'Page'],
            ['title' => 'Manage Files', 'keywords' => 'file files manage upload download preview', 'route' => 'files.index', 'permission' => 'file_view', 'icon' => 'bi-folder2-open', 'type' => 'File Management'],
            ['title' => 'File Categories', 'keywords' => 'category categories file categories', 'route' => 'files.categories.index', 'permission' => 'file_view', 'icon' => 'bi-tags-fill', 'type' => 'File Management'],
            ['title' => 'Teachers', 'keywords' => 'teacher teachers user management', 'route' => 'users.teachers.index', 'permission' => 'teacher_view', 'icon' => 'bi-person-badge-fill', 'type' => 'User Management'],
            ['title' => 'Designations', 'keywords' => 'designation designations user management', 'route' => 'users.designations.index', 'permission' => 'designation_view', 'icon' => 'bi-person-lines-fill', 'type' => 'User Management'],
            ['title' => 'College Sessions', 'keywords' => 'session sessions college academic', 'route' => 'academic.sessions.index', 'permission' => 'session_view', 'icon' => 'bi-calendar-check', 'type' => 'Academic Structure'],
            ['title' => 'College Years', 'keywords' => 'year years college academic', 'route' => 'academic.years.index', 'permission' => 'year_view', 'icon' => 'bi-calendar3', 'type' => 'Academic Structure'],
            ['title' => 'Classes', 'keywords' => 'class classes academic', 'route' => 'academic.classes.index', 'permission' => 'class_view', 'icon' => 'bi-collection', 'type' => 'Academic Structure'],
            ['title' => 'General Settings', 'keywords' => 'settings general logo icon capacity', 'route' => 'settings.general.edit', 'permission' => 'setting_view', 'icon' => 'bi-gear-fill', 'type' => 'Settings'],
            ['title' => 'Roles', 'keywords' => 'role roles permission settings', 'route' => 'settings.roles.index', 'permission' => 'role_view', 'icon' => 'bi-shield-lock-fill', 'type' => 'Settings'],
            ['title' => 'Permissions', 'keywords' => 'permission permissions role settings', 'route' => 'settings.permissions.index', 'permission' => 'permission_view', 'icon' => 'bi-key-fill', 'type' => 'Settings'],
            ['title' => 'My Profile', 'keywords' => 'profile account password photo', 'route' => 'settings.profile.edit', 'permission' => null, 'icon' => 'bi-person-circle', 'type' => 'Account'],
        ];

        foreach ($pages as $page) {
            if (!$this->can($user, $page['permission'])) {
                continue;
            }

            if (!Str::contains(Str::lower($page['title'].' '.$page['keywords']), Str::lower($query))) {
                continue;
            }

            $results->push($this->result(
                $page['title'],
                $page['type'],
                $page['type'],
                $page['icon'],
                route($page['route'])
            ));
        }
    }

    private function searchFiles(Collection $results, string $query, $user): void
    {
        if (!$this->can($user, 'file_view')) {
            return;
        }

        $files = AcademicFile::query()
            ->with(['year', 'academicClass', 'category', 'uploader'])
            ->when(!$this->canManageAllFiles($user), fn (Builder $builder) => $builder->where('uploaded_by', $user?->id))
            ->where(function (Builder $builder) use ($query) {
                $builder->where('title', 'like', "%{$query}%")
                    ->orWhere('file_name', 'like', "%{$query}%")
                    ->orWhere('file_type', 'like', "%{$query}%")
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', "%{$query}%"))
                    ->orWhereHas('year', fn (Builder $year) => $year->where('name', 'like', "%{$query}%"))
                    ->orWhereHas('academicClass', fn (Builder $class) => $class->where('name', 'like', "%{$query}%"));
            })
            ->latest()
            ->limit(6)
            ->get();

        foreach ($files as $file) {
            $results->push($this->result(
                $file->title ?: $file->file_name,
                trim(($file->year?->name ? $file->year->name.' · ' : '').($file->academicClass?->name ? $file->academicClass->name.' · ' : '').($file->category?->name ?: 'File')),
                'File',
                $file->icon_name ?? 'bi-file-earmark',
                route('files.index', ['search' => $file->title ?: $file->file_name])
            ));
        }
    }

    private function searchFileCategories(Collection $results, string $query, $user): void
    {
        if (!$this->can($user, 'file_view')) {
            return;
        }

        FileCategory::query()
            ->where('name', 'like', "%{$query}%")
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->each(function (FileCategory $category) use ($results) {
                $results->push($this->result(
                    $category->name,
                    'File Category',
                    'Category',
                    'bi-tags-fill',
                    route('files.index', ['file_category_id' => $category->id])
                ));
            });
    }

    private function searchAcademicStructure(Collection $results, string $query, $user): void
    {
        if ($this->can($user, 'session_view')) {
            CollegeSession::query()
                ->where('name', 'like', "%{$query}%")
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->each(fn (CollegeSession $session) => $results->push($this->result(
                    $session->name,
                    'College Session',
                    'Academic',
                    'bi-calendar-check',
                    route('academic.sessions.index', ['search' => $session->name])
                )));
        }

        if ($this->can($user, 'year_view')) {
            CollegeYear::query()
                ->where('name', 'like', "%{$query}%")
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(3)
                ->get()
                ->each(fn (CollegeYear $year) => $results->push($this->result(
                    $year->name,
                    'College Year',
                    'Academic',
                    'bi-calendar3',
                    route('academic.years.index', ['search' => $year->name])
                )));
        }

        if ($this->can($user, 'class_view')) {
            AcademicClass::query()
                ->with('year')
                ->where('name', 'like', "%{$query}%")
                ->orderBy('name')
                ->limit(4)
                ->get()
                ->each(fn (AcademicClass $class) => $results->push($this->result(
                    $class->name,
                    $class->year?->name ?: 'Class',
                    'Academic',
                    'bi-collection',
                    route('academic.classes.index', ['search' => $class->name])
                )));
        }
    }

    private function searchUserManagement(Collection $results, string $query, $user): void
    {
        if ($this->can($user, 'teacher_view')) {
            User::query()
                ->where('user_type', 'teacher')
                ->with('designation')
                ->where(function (Builder $builder) use ($query) {
                    $builder->where('name', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                })
                ->orderBy('name')
                ->limit(5)
                ->get()
                ->each(fn (User $teacher) => $results->push($this->result(
                    $teacher->name,
                    trim(($teacher->designation?->name ? $teacher->designation->name.' · ' : '').$teacher->email),
                    'Teacher',
                    'bi-person-badge-fill',
                    route('users.teachers.index', ['search' => $teacher->name])
                )));
        }

        if ($this->can($user, 'designation_view')) {
            Designation::query()
                ->where('name', 'like', "%{$query}%")
                ->orderBy('name')
                ->limit(4)
                ->get()
                ->each(fn (Designation $designation) => $results->push($this->result(
                    $designation->name,
                    'Designation',
                    'User Management',
                    'bi-person-lines-fill',
                    route('users.designations.index', ['search' => $designation->name])
                )));
        }
    }

    private function searchSettings(Collection $results, string $query, $user): void
    {
        if ($this->can($user, 'role_view')) {
            Role::query()
                ->where('name', 'like', "%{$query}%")
                ->orderBy('name')
                ->limit(3)
                ->get()
                ->each(fn (Role $role) => $results->push($this->result(
                    $role->name,
                    'Role',
                    'Settings',
                    'bi-shield-lock-fill',
                    route('settings.roles.index', ['search' => $role->name])
                )));
        }

        if ($this->can($user, 'permission_view')) {
            Permission::query()
                ->where(function (Builder $builder) use ($query) {
                    $builder->where('name', 'like', "%{$query}%")
                        ->orWhere('group_name', 'like', "%{$query}%");
                })
                ->orderBy('group_name')
                ->orderBy('name')
                ->limit(5)
                ->get()
                ->each(fn (Permission $permission) => $results->push($this->result(
                    $permission->name,
                    $permission->group_name ?: 'Permission',
                    'Settings',
                    'bi-key-fill',
                    route('settings.permissions.index', ['search' => $permission->name])
                )));
        }
    }

    private function can($user, ?string $permission): bool
    {
        if (!$permission) {
            return (bool) $user;
        }

        return (bool) ($user && method_exists($user, 'can') && $user->can($permission));
    }

    private function canManageAllFiles($user): bool
    {
        if (!$user) {
            return false;
        }

        return ($user->user_type ?? null) === 'admin'
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin', 'super admin', 'admin', 'super-admin']));
    }

    private function result(string $title, ?string $subtitle, string $type, string $icon, string $url): array
    {
        return [
            'title' => $title,
            'subtitle' => $subtitle ?: $type,
            'type' => $type,
            'icon' => $icon,
            'url' => $url,
        ];
    }
}
