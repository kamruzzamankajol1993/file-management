<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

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

        $permissionGroups = Permission::query()->orderBy('group_name')->orderBy('name')->get()->groupBy('group_name');
        return view('settings.roles.index', compact('roles', 'permissionGroups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role = Role::query()->create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($request->input('permissions', []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, 'Role created successfully.');
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role->update(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($request->input('permissions', []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role)
    {
        if ($role->users()->exists()) {
            return $request->ajax()
                ? response()->json(['message' => 'This role is assigned to users. Remove assignment first.'], 422)
                : back()->withErrors(['role' => 'This role is assigned to users. Remove assignment first.']);
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        return $this->successResponse($request, 'Role deleted successfully.');
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
