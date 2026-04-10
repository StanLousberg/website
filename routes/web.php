<?php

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
        Route::get('admin/users', UsersController::class)->name('admin.users');
    });
});

require __DIR__.'/settings.php';
