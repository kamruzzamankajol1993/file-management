<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        $permissions = Permission::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('group_name', 'like', "%{$search}%");
            })
            ->orderBy('group_name')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('settings.permissions.partials.table', compact('permissions'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $permissions])->render(),
            ]);
        }

        return view('settings.permissions.index', compact('permissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
            'group_name' => ['required', 'string', 'max:255'],
            'guard_name' => ['nullable', 'string', 'max:50'],
        ]);

        $data['guard_name'] = $data['guard_name'] ?? 'web';
        Permission::query()->create($data);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, 'Permission created successfully.');
    }

    public function update(Request $request, Permission $permission)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'group_name' => ['required', 'string', 'max:255'],
            'guard_name' => ['nullable', 'string', 'max:50'],
        ]);

        $data['guard_name'] = $data['guard_name'] ?? 'web';
        $permission->update($data);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, 'Permission updated successfully.');
    }

    public function destroy(Request $request, Permission $permission)
    {
        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, 'Permission deleted successfully.');
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
