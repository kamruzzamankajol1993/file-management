<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class CacheController extends Controller
{
    public function clear(): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');

            return back()->with('success', 'System cache cleared successfully.');
        } catch (Throwable $e) {
            Log::error('Clear cache failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->withErrors(['cache' => 'Cache clear failed. Please run php artisan optimize:clear manually.']);
        }
    }
}
