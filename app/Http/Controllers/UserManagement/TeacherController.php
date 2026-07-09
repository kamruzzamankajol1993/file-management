<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Role;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $teachers = User::query()
            ->where('user_type', 'teacher')
            ->with(['designation', 'roles'])
            ->withCount('uploadedFiles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('users.teachers.partials.table', compact('teachers'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $teachers])->render(),
            ]);
        }

        $designations = Designation::query()->where('status', 'active')->orderBy('sort_order')->orderBy('name')->get();
        $roles = Role::query()->orderBy('name')->get();
        $activeTab = 'teachers';

        return view('users.index', compact('teachers', 'designations', 'roles', 'activeTab'));
    }

    public function store(Request $request, ImageUploadService $imageUploadService)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'max_file_upload_capacity_mb' => ['nullable', 'integer', 'min:1', 'max:20480'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $data['user_type'] = 'teacher';
        $data['photo'] = $imageUploadService->upload($request->file('photo'), 'teachers', null, 420, 420);

        $teacher = User::query()->create($data);
        $teacher->syncRoles($request->input('roles', []));

        return $this->successResponse($request, 'Teacher created successfully.');
    }

    public function update(Request $request, User $teacher, ImageUploadService $imageUploadService)
    {
        abort_unless($teacher->user_type === 'teacher', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'max_file_upload_capacity_mb' => ['nullable', 'integer', 'min:1', 'max:20480'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        if (!$request->filled('password')) {
            unset($data['password']);
        }

        $data['photo'] = $imageUploadService->upload($request->file('photo'), 'teachers', $teacher->photo, 420, 420);
        $teacher->update($data);
        $teacher->syncRoles($request->input('roles', []));

        return $this->successResponse($request, 'Teacher updated successfully.');
    }

    public function destroy(Request $request, User $teacher, ImageUploadService $imageUploadService)
    {
        abort_unless($teacher->user_type === 'teacher', 404);
        $imageUploadService->delete($teacher->photo);
        $teacher->delete();

        return $this->successResponse($request, 'Teacher deleted successfully.');
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
