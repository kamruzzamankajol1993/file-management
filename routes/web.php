<?php

use App\Http\Controllers\Academic\AcademicClassController;
use App\Http\Controllers\Academic\CollegeSessionController;
use App\Http\Controllers\Academic\YearController;
use App\Http\Controllers\Auth\ForgotPasswordOtpController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileManagement\FileCategoryController;
use App\Http\Controllers\FileManagement\FileController;
use App\Http\Controllers\Settings\GeneralSettingController;
use App\Http\Controllers\Settings\PermissionController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\System\CacheController;
use App\Http\Controllers\System\GlobalSearchController;
use App\Http\Controllers\UserManagement\DesignationController;
use App\Http\Controllers\UserManagement\TeacherController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

    Route::get('/forgot-password', [ForgotPasswordOtpController::class, 'showEmailForm'])->name('password.request');
    Route::post('/forgot-password/send-otp', [ForgotPasswordOtpController::class, 'sendOtp'])->name('password.otp.send');
    Route::get('/forgot-password/verify-otp', [ForgotPasswordOtpController::class, 'showOtpForm'])->name('password.otp.form');
    Route::post('/forgot-password/verify-otp', [ForgotPasswordOtpController::class, 'verifyOtp'])->name('password.otp.verify');
    Route::get('/forgot-password/reset', [ForgotPasswordOtpController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/forgot-password/reset', [ForgotPasswordOtpController::class, 'reset'])->name('password.reset.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/system/clear-cache', [CacheController::class, 'clear'])->name('system.clear-cache');
    Route::get('/system/global-search', GlobalSearchController::class)->name('system.global-search');

    Route::prefix('user-management')->name('users.')->group(function () {
        Route::resource('teachers', TeacherController::class)->except(['create', 'show', 'edit']);
        Route::resource('designations', DesignationController::class)->except(['create', 'show', 'edit']);
    });

    Route::prefix('academic-structure')->name('academic.')->group(function () {
        Route::resource('sessions', CollegeSessionController::class)->except(['create', 'show', 'edit']);
        Route::resource('years', YearController::class)->except(['create', 'show', 'edit']);
        Route::resource('classes', AcademicClassController::class)->except(['create', 'show', 'edit']);
    });

    Route::prefix('file-management')->name('files.')->group(function () {
        Route::get('categories', [FileCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [FileCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [FileCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [FileCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('classes-by-year/{year}', [FileController::class, 'classesByYear'])->name('classes-by-year');
        Route::get('manage', [FileController::class, 'index'])->name('index');
        Route::post('manage', [FileController::class, 'store'])->name('store');
        Route::get('manage/download-all', [FileController::class, 'downloadAll'])->name('download-all');
        Route::put('manage/{file}', [FileController::class, 'update'])->name('update');
        Route::delete('manage/{file}', [FileController::class, 'destroy'])->name('destroy');
        Route::get('manage/{file}/preview', [FileController::class, 'preview'])->name('preview');
        Route::get('manage/{file}/download', [FileController::class, 'download'])->name('download');
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('general', [GeneralSettingController::class, 'edit'])->name('general.edit');
        Route::post('general', [GeneralSettingController::class, 'update'])->name('general.update');
        Route::resource('roles', RoleController::class)->except(['create', 'show', 'edit']);
        Route::resource('permissions', PermissionController::class)->except(['create', 'show', 'edit']);
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
    });
});
