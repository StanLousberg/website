<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::middleware('role:admin')->group(function () {
        Route::inertia('admin', 'admin/Dashboard')->name('admin.dashboard');
        Route::inertia('admin/settings', 'admin/Settings')->name('admin.settings');
        Route::get('admin/users', UsersController::class)->name('admin.users');
        Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('admin/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::patch('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::delete('admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::delete('admin/users/{user}/two-factor', [UserController::class, 'destroyTwoFactor'])->name('admin.users.two-factor.destroy');
    });
});

require __DIR__.'/settings.php';
