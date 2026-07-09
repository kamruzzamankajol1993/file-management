<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\CollegeYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class AcademicClassController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->can('class_view'), 403);

        $classes = AcademicClass::query()
            ->with('year.session')
            ->withCount('files')
            ->when($request->filled('college_year_id'), fn ($query) => $query->where('college_year_id', $request->input('college_year_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhereHas('year', fn ($yearQuery) => $yearQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('academic.classes.partials.table', compact('classes'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $classes])->render(),
            ]);
        }

        $years = CollegeYear::query()
            ->where('status', 'active')
            ->with('session')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('academic.classes.index', compact('classes', 'years'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->can('class_add'), 403);

        $data = $request->validate([
            'college_year_id' => ['required', 'exists:college_years,id'],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            AcademicClass::query()->create($data);
            return $this->successResponse($request, 'Class created successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Class create failed.');
        }
    }

    public function update(Request $request, AcademicClass $class)
    {
        abort_unless($request->user()?->can('class_update'), 403);

        $data = $request->validate([
            'college_year_id' => ['required', 'exists:college_years,id'],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $class->update($data);
            return $this->successResponse($request, 'Class updated successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Class update failed.');
        }
    }

    public function destroy(Request $request, AcademicClass $class)
    {
        abort_unless($request->user()?->can('class_delete'), 403);

        try {
            if ($class->files()->exists()) {
                $message = 'This class has files. Delete or move those files first.';

                return $request->ajax()
                    ? response()->json(['message' => $message], 422)
                    : back()->withErrors(['class' => $message]);
            }

            $class->delete();
            return $this->successResponse($request, 'Class deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Class delete failed.');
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
        $errorId = 'PDC-CLASS-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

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

        return back()->withInput()->withErrors(['class' => $payload['message'].' Error ID: '.$errorId]);
    }
}
