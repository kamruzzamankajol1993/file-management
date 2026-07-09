<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $designations = Designation::query()->where('status', 'active')->orderBy('name')->get();
        return view('settings.profile', compact('user', 'designations'));
    }

    public function update(Request $request, ImageUploadService $imageUploadService)
    {
        $user = auth()->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (!$request->filled('password')) {
            unset($data['password']);
        }

        $data['photo'] = $imageUploadService->upload($request->file('photo'), 'users', $user->photo, 420, 420);
        $user->update($data);

        return back()->with('success', 'Profile updated successfully.');
    }
}
