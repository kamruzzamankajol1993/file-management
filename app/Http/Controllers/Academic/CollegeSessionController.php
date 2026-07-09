<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\CollegeSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class CollegeSessionController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->can('session_view'), 403);

        $sessions = CollegeSession::query()
            ->withCount('years')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('academic.sessions.partials.table', compact('sessions'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $sessions])->render(),
            ]);
        }

        return view('academic.sessions.index', compact('sessions'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->can('session_add'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:college_sessions,name'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            CollegeSession::query()->create($data);
            return $this->successResponse($request, 'Session created successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Session create failed.');
        }
    }

    public function update(Request $request, CollegeSession $session)
    {
        abort_unless($request->user()?->can('session_update'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('college_sessions', 'name')->ignore($session->id)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $session->update($data);
            return $this->successResponse($request, 'Session updated successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Session update failed.');
        }
    }

    public function destroy(Request $request, CollegeSession $session)
    {
        abort_unless($request->user()?->can('session_delete'), 403);

        try {
            if ($session->years()->exists()) {
                $message = 'This session has college years. Delete or move those years first.';

                return $request->ajax()
                    ? response()->json(['message' => $message], 422)
                    : back()->withErrors(['session' => $message]);
            }

            $session->delete();
            return $this->successResponse($request, 'Session deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'Session delete failed.');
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
        $errorId = 'PDC-SESSION-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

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

        return back()->withInput()->withErrors(['session' => $payload['message'].' Error ID: '.$errorId]);
    }
}
