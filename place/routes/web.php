<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\StoreVerificationDocumentController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Public routes
Route::view('/', 'storefront.home')->name('home');
Route::view('/marketplace', 'storefront.home')->name('marketplace.index');

// Admin Authentication Routes (No middleware)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login']);
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
});

// Customer routes (requires auth)
Route::middleware(['auth'])->group(function () {
    // Dashboard redirect to marketplace for customers
    Route::get('/dashboard', function () {
        return redirect()->route('marketplace.index');
    })->name('dashboard');

    // Settings routes
    Route::redirect('settings', 'settings/profile');
    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

// Admin routes (requires admin auth)
Route::middleware(['admin.auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/stores/{store}/kyc-document', StoreVerificationDocumentController::class)
        ->middleware('admin.role:super_admin,moderator')
        ->name('stores.kyc-document');
});

require __DIR__.'/auth.php';
