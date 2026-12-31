<?php

use App\Http\Controllers\Admin\AccountController as AdminAccountController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeManagementController as AdminEmployeeManagementController;
use App\Http\Controllers\Admin\MedicalRecordController as AdminMedicalRecordController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\TreatmentController as AdminTreatmentController;
use App\Http\Controllers\Karyawan\PortalController as KaryawanPortalController;
use App\Http\Controllers\LandingpageController;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\User\ProfileController as UserProfileController;
use App\Models\Treatment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', LandingpageController::class)->name('home');

Route::get('/app', function (Request $request) {
    return $request->user()
        ? redirect($request->user()->dashboardUrl())
        : redirect()->route('login');
})->name('pwa.start');

Route::middleware(['auth', 'verified', 'role:user'])->prefix('user')->name('user.')->group(function () {
    Route::get('home', fn (Request $request) => Inertia::render('User/Home', [
        'momStamps' => (int) ($request->user()?->mom_stamps ?? 0),
        'babyStamps' => (int) ($request->user()?->baby_stamps ?? 0),
    ]))->name('home');
    Route::get('layanan', fn () => Inertia::render('User/Layanan', [
        'treatments' => Treatment::activeCatalog(),
    ]))->name('layanan');
    Route::get('booking', [UserBookingController::class, 'create'])->name('booking');
    Route::get('booking/slots', [UserBookingController::class, 'slots'])->name('booking.slots');
    Route::post('booking', [UserBookingController::class, 'store'])->name('booking.store');
    Route::get('riwayat', [UserBookingController::class, 'history'])->name('riwayat');
    Route::get('profile', [UserProfileController::class, 'edit'])->name('profile');
    Route::post('profile', [UserProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('pesanan', AdminBookingController::class)->name('pesanan');
    Route::patch('pesanan/schedule', [AdminScheduleController::class, 'updateSchedule'])->name('pesanan.schedule');
    Route::patch('pesanan/bulk-status', [AdminBookingController::class, 'bulkUpdateStatus'])->name('pesanan.bulk-status');
    Route::patch('pesanan/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('pesanan.status');
    Route::delete('pesanan/bulk-destroy', [AdminBookingController::class, 'bulkDestroy'])->name('pesanan.bulk-destroy');
    Route::delete('pesanan/{booking}', [AdminBookingController::class, 'destroy'])->name('pesanan.destroy');
    Route::get('jadwal', AdminScheduleController::class)->name('jadwal');
    Route::patch('jadwal/schedule', [AdminScheduleController::class, 'updateSchedule'])->name('jadwal.schedule');
    Route::post('jadwal/offline-booking', [AdminScheduleController::class, 'storeOfflineBooking'])->name('jadwal.offline-booking');
    Route::get('rekam-medis', AdminMedicalRecordController::class)->name('rekam-medis');
    Route::post('rekam-medis/bulk-stamp', [AdminMedicalRecordController::class, 'bulkUpdateStamp'])->name('rekam-medis.bulk-stamp');
    Route::post('rekam-medis/{customer}/stamp', [AdminMedicalRecordController::class, 'updateStamp'])->name('rekam-medis.stamp');
    Route::get('layanan', AdminTreatmentController::class)->name('layanan');
    Route::post('layanan', [AdminTreatmentController::class, 'store'])->name('layanan.store');
    Route::post('layanan/{treatment}', [AdminTreatmentController::class, 'update'])->name('layanan.update');
    Route::delete('layanan/bulk-destroy', [AdminTreatmentController::class, 'bulkDestroy'])->name('layanan.bulk-destroy');
    Route::delete('layanan/{treatment}', [AdminTreatmentController::class, 'destroy'])->name('layanan.destroy');
    Route::get('akun', AdminAccountController::class)->name('akun');
    Route::post('akun', [AdminAccountController::class, 'store'])->name('akun.store');
    Route::delete('akun/bulk-destroy', [AdminAccountController::class, 'bulkDestroy'])->name('akun.bulk-destroy');
    Route::delete('akun/{account}', [AdminAccountController::class, 'destroy'])->name('akun.destroy');
    Route::prefix('karyawan')->name('karyawan.')->group(function () {
        Route::get('absensi', [AdminEmployeeManagementController::class, 'attendance'])->name('absensi');
        Route::post('absensi', [AdminEmployeeManagementController::class, 'storeAttendance'])->name('absensi.store');
        Route::delete('absensi/{attendance}', [AdminEmployeeManagementController::class, 'destroyAttendance'])->name('absensi.destroy');
        Route::get('komisi', [AdminEmployeeManagementController::class, 'commission'])->name('komisi');
        Route::post('komisi', [AdminEmployeeManagementController::class, 'storeCommission'])->name('komisi.store');
        Route::patch('komisi/{commission}/status', [AdminEmployeeManagementController::class, 'toggleCommissionStatus'])->name('komisi.status');
        Route::delete('komisi/{commission}', [AdminEmployeeManagementController::class, 'destroyCommission'])->name('komisi.destroy');
    });
});

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('pesanan', AdminBookingController::class)->name('pesanan');
    Route::patch('pesanan/bulk-status', [AdminBookingController::class, 'bulkUpdateStatus'])->name('pesanan.bulk-status');
    Route::patch('pesanan/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('pesanan.status');
    Route::delete('pesanan/bulk-destroy', [AdminBookingController::class, 'bulkDestroy'])->name('pesanan.bulk-destroy');
    Route::delete('pesanan/{booking}', [AdminBookingController::class, 'destroy'])->name('pesanan.destroy');
    Route::get('rekam-medis', AdminMedicalRecordController::class)->name('rekam-medis');
    Route::post('rekam-medis/bulk-stamp', [AdminMedicalRecordController::class, 'bulkUpdateStamp'])->name('rekam-medis.bulk-stamp');
    Route::post('rekam-medis/{customer}/stamp', [AdminMedicalRecordController::class, 'updateStamp'])->name('rekam-medis.stamp');
    Route::get('layanan', AdminTreatmentController::class)->name('layanan');
    Route::post('layanan', [AdminTreatmentController::class, 'store'])->name('layanan.store');
    Route::post('layanan/{treatment}', [AdminTreatmentController::class, 'update'])->name('layanan.update');
    Route::delete('layanan/bulk-destroy', [AdminTreatmentController::class, 'bulkDestroy'])->name('layanan.bulk-destroy');
    Route::delete('layanan/{treatment}', [AdminTreatmentController::class, 'destroy'])->name('layanan.destroy');
});

Route::middleware(['auth', 'verified', 'role:karyawan'])->prefix('karyawan')->name('karyawan.')->group(function () {
    Route::get('home', [KaryawanPortalController::class, 'home'])->name('home');
    Route::post('absensi', [KaryawanPortalController::class, 'storeAttendance'])->name('absensi.store');
    Route::delete('absensi/libur/{attendance}', [KaryawanPortalController::class, 'destroyHoliday'])->name('absensi.libur.destroy');
    Route::get('jadwal', [KaryawanPortalController::class, 'schedule'])->name('jadwal');
    Route::get('pendapatan', [KaryawanPortalController::class, 'income'])->name('pendapatan');
    Route::get('profile', [KaryawanPortalController::class, 'profile'])->name('profile');
    Route::post('profile', [KaryawanPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('pesanan', AdminBookingController::class)->name('pesanan');
    Route::patch('pesanan/bulk-status', [AdminBookingController::class, 'bulkUpdateStatus'])->name('pesanan.bulk-status');
    Route::patch('pesanan/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('pesanan.status');
    Route::delete('pesanan/bulk-destroy', [AdminBookingController::class, 'bulkDestroy'])->name('pesanan.bulk-destroy');
    Route::delete('pesanan/{booking}', [AdminBookingController::class, 'destroy'])->name('pesanan.destroy');
    Route::get('rekam-medis', AdminMedicalRecordController::class)->name('rekam-medis');
    Route::post('rekam-medis/bulk-stamp', [AdminMedicalRecordController::class, 'bulkUpdateStamp'])->name('rekam-medis.bulk-stamp');
    Route::post('rekam-medis/{customer}/stamp', [AdminMedicalRecordController::class, 'updateStamp'])->name('rekam-medis.stamp');
    Route::get('layanan', AdminTreatmentController::class)->name('layanan');
    Route::post('layanan', [AdminTreatmentController::class, 'store'])->name('layanan.store');
    Route::post('layanan/{treatment}', [AdminTreatmentController::class, 'update'])->name('layanan.update');
    Route::delete('layanan/bulk-destroy', [AdminTreatmentController::class, 'bulkDestroy'])->name('layanan.bulk-destroy');
    Route::delete('layanan/{treatment}', [AdminTreatmentController::class, 'destroy'])->name('layanan.destroy');
});

require __DIR__.'/auth.php';
