<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\GeneralSetting;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class GeneralSettingController extends Controller
{
    public function edit()
    {
        $setting = GeneralSetting::current();
        return view('settings.general', compact('setting'));
    }

    public function update(Request $request, ImageUploadService $imageUploadService)
    {
        $setting = GeneralSetting::current();

        $data = $request->validate([
            'system_name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:30'],
            'max_file_upload_capacity_mb' => ['required', 'integer', 'min:1', 'max:20480'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'icon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:1024'],
        ]);

        $data['logo'] = $imageUploadService->upload($request->file('logo'), 'settings', $setting->logo, 360, 120);
        $data['icon'] = $imageUploadService->upload($request->file('icon'), 'settings', $setting->icon, 96, 96);

        $setting->update($data);

        return back()->with('success', 'General settings updated successfully.');
    }
}
