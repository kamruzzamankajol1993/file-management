<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class DesignationController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->can('designation_view'), 403);

        $designations = Designation::query()
            ->withCount('users')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('users.designations.partials.table', compact('designations'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $designations])->render(),
            ]);
        }

        $activeTab = 'designations';
        return view('users.designations.index', compact('designations', 'activeTab'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->can('designation_add'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:designations,name'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            Designation::query()->create($data);
            return $this->successResponse($request, 'Designation created successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Designation create failed.');
        }
    }

    public function update(Request $request, Designation $designation)
    {
        abort_unless($request->user()?->can('designation_update'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('designations', 'name')->ignore($designation->id)],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $designation->update($data);
            return $this->successResponse($request, 'Designation updated successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Designation update failed.');
        }
    }

    public function destroy(Request $request, Designation $designation)
    {
        abort_unless($request->user()?->can('designation_delete'), 403);

        try {
            if ($designation->users()->exists()) {
                $message = 'This designation is assigned to users. Remove assignment first.';

                return $request->ajax()
                    ? response()->json(['message' => $message], 422)
                    : back()->withErrors(['designation' => $message]);
            }

            $designation->delete();
            return $this->successResponse($request, 'Designation deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Designation delete failed.');
        }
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
        $errorId = 'PDC-DESIGNATION-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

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

        return back()->withInput()->withErrors(['designation' => $payload['message'].' Error ID: '.$errorId]);
    }
}
