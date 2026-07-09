<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    private const DEFAULT_GUARD = 'web';

    public function index(Request $request)
    {
        $permissions = Permission::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('group_name', 'like', "%{$search}%");
                });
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
        $groupName = $this->validatedGroupName($request);
        $permissionNames = $this->validatedPermissionNames($request);

        $existingNames = Permission::query()
            ->where('guard_name', self::DEFAULT_GUARD)
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all();

        if (!empty($existingNames)) {
            throw ValidationException::withMessages([
                'permission_names' => 'Already exists: ' . implode(', ', $existingNames),
            ]);
        }

        foreach ($permissionNames as $permissionName) {
            Permission::query()->create([
                'name' => $permissionName,
                'group_name' => $groupName,
                'guard_name' => self::DEFAULT_GUARD,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, count($permissionNames) . ' permission(s) created successfully.');
    }

    public function update(Request $request, Permission $permission)
    {
        $groupName = $this->validatedGroupName($request);
        $permissionNames = $this->validatedPermissionNames($request);

        $existingNames = Permission::query()
            ->where('guard_name', self::DEFAULT_GUARD)
            ->whereIn('name', $permissionNames)
            ->where('id', '!=', $permission->id)
            ->pluck('name')
            ->all();

        if (!empty($existingNames)) {
            throw ValidationException::withMessages([
                'permission_names' => 'Already exists: ' . implode(', ', $existingNames),
            ]);
        }

        $permission->update([
            'name' => $permissionNames[0],
            'group_name' => $groupName,
            'guard_name' => self::DEFAULT_GUARD,
        ]);

        foreach (array_slice($permissionNames, 1) as $permissionName) {
            Permission::query()->create([
                'name' => $permissionName,
                'group_name' => $groupName,
                'guard_name' => self::DEFAULT_GUARD,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $message = count($permissionNames) > 1
            ? 'Permission updated and extra permission(s) created successfully.'
            : 'Permission updated successfully.';

        return $this->successResponse($request, $message);
    }

    public function destroy(Request $request, Permission $permission)
    {
        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->successResponse($request, 'Permission deleted successfully.');
    }

    private function validatedGroupName(Request $request): string
    {
        $validator = Validator::make($request->all(), [
            'group_name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return trim((string) $request->input('group_name'));
    }

    private function validatedPermissionNames(Request $request): array
    {
        $rawNames = $request->input('permission_names', []);

        if (!is_array($rawNames)) {
            $rawNames = [$rawNames];
        }

        if ($request->filled('name')) {
            $rawNames[] = $request->input('name');
        }

        $permissionNames = collect($rawNames)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $validator = Validator::make(['permission_names' => $permissionNames], [
            'permission_names' => ['required', 'array', 'min:1'],
            'permission_names.*' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\.\-]+$/'],
        ], [
            'permission_names.*.regex' => 'Permission name can contain only letters, numbers, underscore, dot and dash.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $permissionNames;
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
