<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\CollegeSession;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CollegeSessionController extends Controller
{
    public function index(Request $request)
    {
        $sessions = CollegeSession::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:college_sessions,name'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        CollegeSession::query()->create($data);
        return $this->successResponse($request, 'Session created successfully.');
    }

    public function update(Request $request, CollegeSession $session)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('college_sessions', 'name')->ignore($session->id)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $session->update($data);
        return $this->successResponse($request, 'Session updated successfully.');
    }

    public function destroy(Request $request, CollegeSession $session)
    {
        $session->delete();
        return $this->successResponse($request, 'Session deleted successfully.');
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
