<?php

namespace App\Http\Controllers\FileManagement;

use App\Http\Controllers\Controller;
use App\Models\FileCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class FileCategoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->can('file_view'), 403);

        $categories = FileCategory::query()
            ->withCount(['files' => function ($query) use ($request) {
                if (!$this->canManageAllFiles($request->user())) {
                    $query->where('uploaded_by', $request->user()?->id);
                }
            }])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('files.categories.partials.table', compact('categories'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $categories])->render(),
            ]);
        }

        return view('files.categories.index', [
            'title' => 'File Categories',
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->can('file_add'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:file_categories,name'],
            'color' => ['nullable', 'integer', 'min:1', 'max:6'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            FileCategory::query()->create($data);
            return $this->successResponse($request, 'File category created successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'File category create failed.');
        }
    }

    public function update(Request $request, FileCategory $category)
    {
        abort_unless($request->user()?->can('file_update'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('file_categories', 'name')->ignore($category->id)],
            'color' => ['nullable', 'integer', 'min:1', 'max:6'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $category->update($data);
            return $this->successResponse($request, 'File category updated successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'File category update failed.');
        }
    }

    public function destroy(Request $request, FileCategory $category)
    {
        abort_unless($request->user()?->can('file_delete'), 403);

        try {
            if ($category->files()->exists()) {
                return response()->json([
                    'message' => 'This category has files. Move/delete those files before deleting the category.',
                ], 422);
            }

            $category->delete();
            return $this->successResponse($request, 'File category deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'File category delete failed.');
        }
    }


    private function canManageAllFiles($user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->user_type === 'admin'
            || $user->hasAnyRole(['Super Admin', 'Admin', 'super admin', 'admin', 'super-admin']);
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, Throwable $exception, string $message)
    {
        $errorId = 'PDC-FILE-CATEGORY-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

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

        return back()->withInput()->withErrors(['file_category' => $payload['message'].' Error ID: '.$errorId]);
    }
}
