<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Customer;
use App\Http\Controllers\RaffleDisplayController;
use Illuminate\Support\Facades\Route;

/* ---------------- Customer ---------------- */

Route::get('/', [Customer\LandingController::class, 'index'])->name('home');
Route::get('/book', [Customer\BookingFlowController::class, 'page'])->name('book');

Route::prefix('api')->group(function () {
    Route::get('/state', [Customer\BookingFlowController::class, 'state'])->middleware('throttle:120,1');
    Route::post('/otp/send', [Customer\OtpController::class, 'send'])->middleware('throttle:10,1');
    Route::post('/otp/verify', [Customer\OtpController::class, 'verify'])->middleware('throttle:20,1');
    Route::post('/otp/logout', [Customer\OtpController::class, 'logout']);

    Route::middleware(['verified.email', 'throttle:30,1'])->group(function () {
        Route::get('/reference', [Customer\BookingFlowController::class, 'reference']);
        Route::post('/bookings', [Customer\BookingFlowController::class, 'store']);
    });
});

Route::get('/tickets/{booking}/download', [Customer\TicketDownloadController::class, 'download'])
    ->middleware('signed')->name('tickets.download');

Route::get('/raffle/display', [RaffleDisplayController::class, 'index'])->name('raffle.display');
Route::get('/raffle/display/state', [RaffleDisplayController::class, 'state'])->name('raffle.display.state');

/* ---------------- Admin ---------------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::post('/password', [Admin\AuthController::class, 'password'])->name('password');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/event', [Admin\EventSettingsController::class, 'edit'])->name('event');
        Route::put('/event', [Admin\EventSettingsController::class, 'update'])->name('event.update');

        Route::get('/email', [Admin\EmailSettingsController::class, 'edit'])->name('email');
        Route::put('/email', [Admin\EmailSettingsController::class, 'update'])->name('email.update');
        Route::post('/email/test', [Admin\EmailSettingsController::class, 'test'])->middleware('throttle:5,1')->name('email.test');

        Route::get('/categories', [Admin\TicketCategoryController::class, 'index'])->name('categories');
        Route::post('/categories', [Admin\TicketCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [Admin\TicketCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [Admin\TicketCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/tables', [Admin\TableController::class, 'index'])->name('tables');
        Route::post('/tables/plan', [Admin\TableController::class, 'uploadPlan'])->name('tables.plan');
        Route::post('/tables/layout', [Admin\TableController::class, 'layout'])->name('tables.layout');
        Route::post('/tables', [Admin\TableController::class, 'store'])->name('tables.store');
        Route::put('/tables/{table}', [Admin\TableController::class, 'update'])->name('tables.update');
        Route::delete('/tables/{table}', [Admin\TableController::class, 'destroy'])->name('tables.destroy');

        Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings');
        Route::get('/bookings/export', [Admin\BookingController::class, 'export'])->name('bookings.export');
        Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/approve', [Admin\BookingController::class, 'approve'])->name('bookings.approve');
        Route::post('/bookings/{booking}/reject', [Admin\BookingController::class, 'reject'])->name('bookings.reject');
        Route::post('/bookings/{booking}/cancel', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::put('/bookings/{booking}/notes', [Admin\BookingController::class, 'notes'])->name('bookings.notes');
        Route::get('/bookings/{booking}/tickets', [Admin\BookingController::class, 'tickets'])->name('bookings.tickets');
        Route::post('/bookings/{booking}/payments', [Admin\PaymentController::class, 'store'])->name('payments.store');

        Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments');
        Route::delete('/payments/{payment}', [Admin\PaymentController::class, 'destroy'])->name('payments.destroy');
        Route::get('/payments/{payment}/receipt', [Admin\PaymentController::class, 'receipt'])->name('payments.receipt');

        Route::get('/checkin', [Admin\CheckinController::class, 'show'])->name('checkin');
        Route::post('/checkin', [Admin\CheckinController::class, 'check'])->name('checkin.submit');

        Route::get('/raffle', [Admin\RaffleController::class, 'index'])->name('raffle');
        Route::post('/raffle/start', [Admin\RaffleController::class, 'start'])->name('raffle.start');
        Route::post('/raffle/draw', [Admin\RaffleController::class, 'draw'])->name('raffle.draw');
        Route::post('/raffle/reset', [Admin\RaffleController::class, 'reset'])->name('raffle.reset');

        Route::get('/activity', [Admin\ActivityLogController::class, 'index'])->name('activity');
    });
});
