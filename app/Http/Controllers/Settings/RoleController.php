<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::query()
            ->with('permissions')
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('settings.roles.partials.table', compact('roles'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $roles])->render(),
            ]);
        }

        $permissionGroups = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($permission) => $permission->group_name ?: 'General');

        return view('settings.roles.index', compact('roles', 'permissionGroups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', 'web')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable', 'integer'],
        ]);

        try {
            $permissions = $this->resolveWebPermissions($request->input('permissions', []));

            DB::transaction(function () use ($data, $permissions): void {
                $role = Role::query()->create([
                    'name' => $data['name'],
                    'guard_name' => 'web',
                ]);

                // Spatie version safe: assign by permission name, not raw checkbox IDs.
                $role->syncPermissions($permissions->pluck('name')->all());
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->successResponse($request, 'Role created and permissions assigned successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Role create/permission assign');
        }
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable', 'integer'],
        ]);

        try {
            $permissions = $this->resolveWebPermissions($request->input('permissions', []));

            DB::transaction(function () use ($role, $data, $permissions): void {
                $role->forceFill([
                    'name' => $data['name'],
                    'guard_name' => 'web',
                ])->save();

                // Spatie version safe: assign by permission name, not raw checkbox IDs.
                $role->syncPermissions($permissions->pluck('name')->all());
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->successResponse($request, 'Role updated and permissions assigned successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Role update/permission assign');
        }
    }

    public function destroy(Request $request, Role $role)
    {
        try {
            if ($role->users()->exists()) {
                return $request->ajax()
                    ? response()->json(['message' => 'This role is assigned to users. Remove assignment first.'], 422)
                    : back()->withErrors(['role' => 'This role is assigned to users. Remove assignment first.']);
            }

            $role->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->successResponse($request, 'Role deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Role delete');
        }
    }

    private function resolveWebPermissions(array $permissionIds)
    {
        $ids = collect($permissionIds)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('id', $ids->all())
            ->get();

        if ($permissions->count() !== $ids->count()) {
            $foundIds = $permissions->pluck('id')->map(fn ($id) => (int) $id)->all();
            $missingIds = $ids->diff($foundIds)->values()->all();

            throw ValidationException::withMessages([
                'permissions' => 'Invalid permission selected. Missing or non-web permission IDs: '.implode(', ', $missingIds),
            ]);
        }

        return $permissions;
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, Throwable $exception, string $context)
    {
        $errorId = (string) Str::uuid();

        Log::error($context.' failed', [
            'error_id' => $errorId,
            'message' => $exception->getMessage(),
            'exception' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'input' => $request->except(['password', 'password_confirmation', '_token']),
            'trace' => $exception->getTraceAsString(),
        ]);

        $message = $context.' failed: '.$exception->getMessage();
        $details = [
            'error_id' => $errorId,
            'exception' => get_class($exception),
            'exception_message' => $exception->getMessage(),
            'exception_file' => $exception->getFile(),
            'exception_line' => $exception->getLine(),
            'log_file' => storage_path('logs/laravel.log'),
        ];

        if ($request->ajax()) {
            return response()->json(array_merge(['message' => $message], $details), 500);
        }

        return back()->withInput()->withErrors([
            'role' => $message.' | File: '.$exception->getFile().' | Line: '.$exception->getLine().' | Error ID: '.$errorId,
        ]);
    }
}
