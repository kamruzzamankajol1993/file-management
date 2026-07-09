<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\CollegeSession;
use App\Models\CollegeYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class YearController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->can('year_view'), 403);

        $years = CollegeYear::query()
            ->with('session')
            ->withCount('classes')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('session', fn ($sessionQuery) => $sessionQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('academic.years.partials.table', compact('years'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $years])->render(),
            ]);
        }

        $sessions = CollegeSession::query()
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();

        return view('academic.years.index', compact('years', 'sessions'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->can('year_add'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'session_id' => ['required', 'exists:college_sessions,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $data['sort_order'] = CollegeYear::query()->max('sort_order') + 1;
            CollegeYear::query()->create($data);
            return $this->successResponse($request, 'College year created successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'College year create failed.');
        }
    }

    public function update(Request $request, CollegeYear $year)
    {
        abort_unless($request->user()?->can('year_update'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'session_id' => ['required', 'exists:college_sessions,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $year->update($data);
            return $this->successResponse($request, 'College year updated successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'College year update failed.');
        }
    }

    public function destroy(Request $request, CollegeYear $year)
    {
        abort_unless($request->user()?->can('year_delete'), 403);

        try {
            if ($year->classes()->exists() || $year->files()->exists()) {
                $message = 'This college year has classes or files. Delete or move those records first.';

                return $request->ajax()
                    ? response()->json(['message' => $message], 422)
                    : back()->withErrors(['year' => $message]);
            }

            $year->delete();
            return $this->successResponse($request, 'College year deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'College year delete failed.');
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
        $errorId = 'PDC-YEAR-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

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

        return back()->withInput()->withErrors(['year' => $payload['message'].' Error ID: '.$errorId]);
    }
}
