<?php

use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\ClosureController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UsageExportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingSeriesController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::redirect('/', '/facilities');

    Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
    Route::get('/facilities/{facility}', [FacilityController::class, 'show'])->name('facilities.show');
    Route::post('/booking-series', [BookingSeriesController::class, 'store'])->name('booking-series.store');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{booking}/check-in', [BookingController::class, 'checkIn'])->name('bookings.check-in');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/waitlist', [WaitlistController::class, 'store'])->name('waitlist.store');

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/approvals/{booking}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{booking}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
        Route::get('/reports/usage.csv', UsageExportController::class)->name('reports.usage');
        Route::post('/facilities/{facility}/closures', [ClosureController::class, 'store'])->name('closures.store');
    });
});
