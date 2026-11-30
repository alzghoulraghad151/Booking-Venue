<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Owner\OwnerBookingController;
use App\Http\Controllers\Owner\OwnerProfileController;
use App\Http\Controllers\PublicBookingController;


Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        Route::get('/bookings', [AdminBookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])
            ->name('bookings.show');

       
        Route::delete('/bookings/{booking}/review', [AdminBookingController::class, 'destroyReview'])
            ->name('bookings.review.destroy');
    });

Route::prefix('owner')
    ->name('owner.')
    ->middleware(['auth', 'owner'])
    ->group(function () {

        Route::get('/', fn () => redirect()->route('owner.dashboard'))->name('index');

        Route::get('/bookings', [OwnerBookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/bookings/{booking}', [OwnerBookingController::class, 'show'])
            ->name('bookings.show');

        Route::patch('/bookings/{booking}/confirm', [OwnerBookingController::class, 'confirm'])
            ->name('bookings.confirm');

        Route::patch('/bookings/{booking}/reject', [OwnerBookingController::class, 'reject'])
            ->name('bookings.reject');

        Route::get('/profile', [OwnerProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::patch('/profile', [OwnerProfileController::class, 'update'])
            ->name('profile.update');
    });

Route::middleware(['auth', 'organizer'])->group(function () {

    Route::get('/spaces/{space}/book/availability', [PublicBookingController::class, 'availability'])
        ->name('bookings.availability');
    Route::get('/spaces/{space}/book', [PublicBookingController::class, 'create'])
        ->name('bookings.create');

    Route::post('/spaces/{space}/book', [PublicBookingController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('bookings.store');
});
