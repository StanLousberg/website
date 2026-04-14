<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEmailLayoutController;
use App\Http\Controllers\Admin\AdminEmailsController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\CookieConsentController;
use App\Http\Controllers\GuestLocaleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('terms-of-service', 'TermsOfService')->name('terms-of-service');
Route::inertia('privacy-policy', 'PrivacyPolicy')->name('privacy-policy');

Route::post('locale', GuestLocaleController::class)->name('locale.store');
Route::post('cookie-consent', CookieConsentController::class)->name('cookie-consent.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::middleware('role:admin')->group(function () {
        Route::get('admin', AdminDashboardController::class)->name('admin.dashboard');
        Route::get('admin/emails', AdminEmailsController::class)->name('admin.emails');
        Route::get('admin/emails/layout', [AdminEmailLayoutController::class, 'edit'])->name('admin.emails.layout');
        Route::patch('admin/emails/layout', [AdminEmailLayoutController::class, 'update'])->name('admin.emails.layout.update');
        Route::post('admin/emails/layout/send-test', [AdminEmailLayoutController::class, 'sendTest'])->name('admin.emails.layout.send-test')->middleware('throttle:10,1');
        Route::get('admin/emails/{emailTemplate}', [AdminEmailsController::class, 'show'])->name('admin.emails.show');
        Route::patch('admin/emails/{emailTemplate}', [AdminEmailsController::class, 'update'])->name('admin.emails.update');
        Route::post('admin/emails/{emailTemplate}/send-test', [AdminEmailsController::class, 'sendTest'])->name('admin.emails.send-test')->middleware('throttle:10,1');
        Route::get('admin/settings', [AdminSettingsController::class, 'edit'])->name('admin.settings');
        Route::patch('admin/settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');
        Route::get('admin/users', UsersController::class)->name('admin.users');
        Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('admin/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::patch('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::delete('admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::delete('admin/users/{user}/two-factor', [UserController::class, 'destroyTwoFactor'])->name('admin.users.two-factor.destroy');
    });
});

require __DIR__.'/settings.php';
