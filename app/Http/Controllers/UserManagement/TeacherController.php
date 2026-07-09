<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Models\AcademicFile;
use App\Models\Designation;
use App\Models\Role;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->can('teacher_view'), 403);

        $teachers = User::query()
            ->where('user_type', 'teacher')
            ->with(['designation', 'roles'])
            ->withCount('uploadedFiles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $stats = $this->teacherStats();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('users.teachers.partials.table', compact('teachers'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $teachers])->render(),
                'stats' => $stats,
            ]);
        }

        $designations = Designation::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $activeTab = 'teachers';

        return view('users.index', compact('teachers', 'designations', 'roles', 'activeTab', 'stats'));
    }

    public function store(Request $request, ImageUploadService $imageUploadService)
    {
        abort_unless($request->user()?->can('teacher_add'), 403);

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
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        try {
            $roleNames = $request->input('roles', []);
            unset($data['roles']);

            $data['user_type'] = 'teacher';
            $data['photo'] = $imageUploadService->upload($request->file('photo'), 'teachers', null, 420, 420);

            $teacher = User::query()->create($data);
            $teacher->syncRoles($roleNames);

            return $this->successResponse($request, 'Teacher created successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Teacher create failed.');
        }
    }

    public function update(Request $request, User $teacher, ImageUploadService $imageUploadService)
    {
        abort_unless($request->user()?->can('teacher_update'), 403);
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
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        try {
            $roleNames = $request->input('roles', []);
            unset($data['roles']);

            if (!$request->filled('password')) {
                unset($data['password']);
            }

            $data['photo'] = $imageUploadService->upload($request->file('photo'), 'teachers', $teacher->photo, 420, 420);

            $teacher->update($data);
            $teacher->syncRoles($roleNames);

            return $this->successResponse($request, 'Teacher updated successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Teacher update failed.');
        }
    }

    public function destroy(Request $request, User $teacher, ImageUploadService $imageUploadService)
    {
        abort_unless($request->user()?->can('teacher_delete'), 403);
        abort_unless($teacher->user_type === 'teacher', 404);

        try {
            $imageUploadService->delete($teacher->photo);
            $teacher->syncRoles([]);
            $teacher->delete();

            return $this->successResponse($request, 'Teacher deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Teacher delete failed.');
        }
    }

    private function teacherStats(): array
    {
        return [
            'total_teachers' => User::query()->where('user_type', 'teacher')->count(),
            'active_teachers' => User::query()->where('user_type', 'teacher')->where('status', 'active')->count(),
            'teacher_uploads' => AcademicFile::query()->count(),
        ];
    }

    private function successResponse(Request $request, string $message)
    {
        $payload = [
            'message' => $message,
            'stats' => $this->teacherStats(),
        ];

        if ($request->ajax()) {
            return response()->json($payload);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, Throwable $exception, string $message)
    {
        $errorId = 'PDC-TEACHER-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

        Log::error($message, [
            'error_id' => $errorId,
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ]);

        $payload = [
            'message' => $message.' '.$exception->getMessage(),
            'error_id' => $errorId,
            'exception' => get_class($exception),
            'exception_file' => $exception->getFile(),
            'exception_line' => $exception->getLine(),
            'log_file' => storage_path('logs/laravel.log'),
        ];

        if ($request->ajax()) {
            return response()->json($payload, 500);
        }

        return back()->withInput()->withErrors(['teacher' => $payload['message'].' Error ID: '.$errorId]);
    }
}
