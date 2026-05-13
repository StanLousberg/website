<?php

use App\Http\Controllers\Admin\AdminNotificationPreferencesController;
use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\AppearanceController;
use App\Http\Controllers\Settings\EmailChangeController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'not_suspended'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'not_suspended', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('settings/email/change', [EmailChangeController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('email.change.store');

    Route::get('settings/email/change/confirm/{token}', [EmailChangeController::class, 'confirm'])
        ->name('email.change.confirm');

    Route::post('settings/email/change/resend', [EmailChangeController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('email.change.resend');

    Route::delete('settings/email/change', [EmailChangeController::class, 'destroy'])
        ->name('email.change.destroy');

    Route::get('settings/account', [AccountController::class, 'edit'])->name('account.edit');

    Route::get('settings/security', [SecurityController::class, 'edit'])->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
    Route::patch('settings/appearance', [AppearanceController::class, 'update'])->name('appearance.update');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('settings/notifications', [AdminNotificationPreferencesController::class, 'edit'])->name('notifications.edit');
        Route::patch('settings/notifications', [AdminNotificationPreferencesController::class, 'update'])->name('notifications.update');
    });
});
