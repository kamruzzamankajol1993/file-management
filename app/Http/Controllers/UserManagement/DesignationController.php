<?php

namespace App\Http\Controllers\UserManagement;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DesignationController extends Controller
{
    public function index(Request $request)
    {
        $designations = Designation::query()
            ->withCount('users')
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:designations,name'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        Designation::query()->create($data);
        return $this->successResponse($request, 'Designation created successfully.');
    }

    public function update(Request $request, Designation $designation)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('designations', 'name')->ignore($designation->id)],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $designation->update($data);
        return $this->successResponse($request, 'Designation updated successfully.');
    }

    public function destroy(Request $request, Designation $designation)
    {
        if ($designation->users()->exists()) {
            return $request->ajax()
                ? response()->json(['message' => 'This designation is assigned to users. Remove assignment first.'], 422)
                : back()->withErrors(['designation' => 'This designation is assigned to users. Remove assignment first.']);
        }

        $designation->delete();
        return $this->successResponse($request, 'Designation deleted successfully.');
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
