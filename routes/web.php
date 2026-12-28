<?php

use App\Http\Controllers\LandingpageController;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\User\ProfileController as UserProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', LandingpageController::class)->name('home');

Route::get('/app', function (Request $request) {
    return $request->user()
        ? redirect($request->user()->dashboardUrl())
        : redirect()->route('login');
})->name('pwa.start');

Route::middleware(['auth', 'verified', 'role:user'])->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('User/Home'))->name('dashboard');
    Route::prefix('user')->name('user.')->group(function () {
        Route::get('layanan', fn () => Inertia::render('User/Layanan'))->name('layanan');
        Route::get('booking', fn (Request $request) => Inertia::render('User/Booking', [
            'treatmentId' => $request->query('treatment'),
        ]))->name('booking');
        Route::post('booking', [UserBookingController::class, 'store'])->name('booking.store');
        Route::get('riwayat', [UserBookingController::class, 'history'])->name('riwayat');
        Route::get('profile', [UserProfileController::class, 'edit'])->name('profile');
        Route::post('profile', [UserProfileController::class, 'update'])->name('profile.update');
    });
});

Route::middleware(['auth', 'verified', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
});

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
    Route::get('layanan', fn () => Inertia::render('Admin/Placeholder', ['title' => 'Manajemen Layanan']))->name('layanan');
    Route::get('users', fn () => Inertia::render('Admin/Placeholder', ['title' => 'Manajemen User']))->name('users');
});

Route::middleware(['auth', 'verified', 'role:karyawan'])->prefix('karyawan')->name('karyawan.')->group(function () {
    Route::get('dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
});

require __DIR__.'/auth.php';
