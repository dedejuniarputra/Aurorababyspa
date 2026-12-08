<?php

use App\Http\Controllers\LandingpageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', LandingpageController::class)->name('home');

Route::get('/app', function (Request $request) {
    return $request->user()
        ? redirect($request->user()->dashboardUrl())
        : redirect()->route('login');
})->name('pwa.start');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified', 'role:user'])->name('dashboard');

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
    Route::get('layanan', fn () => Inertia::render('Admin/Placeholder', ['title' => 'Manajemen Layanan']))->name('layanan');
    Route::get('users', fn () => Inertia::render('Admin/Placeholder', ['title' => 'Manajemen User']))->name('users');
});

require __DIR__.'/auth.php';
