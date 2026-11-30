<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\HallController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\MovieSessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SeatController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/halls')->name('home');





Route::resource('movies', MovieController::class)
    ->only(['index', 'show'])
    ->where(['movie' => '[0-9]+']);

Route::resource('halls', HallController::class)
    ->only(['index', 'show'])
    ->where(['hall' => '[0-9]+']);

Route::get('seats/{seat}', [SeatController::class, 'show'])
    ->name('seats.show')
    ->whereNumber('seat');





Route::get('schedule', [ScheduleController::class, 'index'])->name('schedule.index');





Route::get('login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('login', [LoginController::class, 'store'])->name('login.store')->middleware('guest');
Route::post('logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::get('register', [RegisterController::class, 'create'])->name('register')->middleware('guest');
Route::post('register', [RegisterController::class, 'store'])->name('register.store')->middleware('guest');





Route::middleware('auth')->group(function (): void {
    Route::resource('movies', MovieController::class)->except(['index', 'show']);

    Route::resource('halls', HallController::class)->except(['index', 'show']);

    



    Route::prefix('halls/{hall}')->name('halls.seats.')->group(function (): void {
        Route::get('seats/create', [SeatController::class, 'create'])->name('create');
        Route::post('seats', [SeatController::class, 'store'])->name('store');
    });

    Route::get('seats/{seat}/edit', [SeatController::class, 'edit'])->name('seats.edit');
    Route::put('seats/{seat}', [SeatController::class, 'update'])->name('seats.update');
    Route::delete('seats/{seat}', [SeatController::class, 'destroy'])->name('seats.destroy');

    



    Route::get('sessions/occupied', [MovieSessionController::class, 'occupied'])->name('sessions.occupied');
    Route::patch('sessions/{session}/cancel', [MovieSessionController::class, 'cancel'])->name('sessions.cancel');
    Route::resource('sessions', MovieSessionController::class)->only(['index', 'create', 'store', 'edit', 'update']);

    



    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'update']);

    



    Route::resource('services', ServiceController::class)->except(['show']);

    



    Route::get('sessions/{session}/book', [BookingController::class, 'create'])
        ->name('bookings.create')
        ->whereNumber('session');

    Route::post('sessions/{session}/bookings', [BookingController::class, 'store'])
        ->name('bookings.store')
        ->whereNumber('session');

    Route::get('bookings', [ProfileController::class, 'index'])->name('bookings.index');

    Route::get('bookings/{booking}', [BookingController::class, 'payment'])
        ->name('bookings.show')
        ->whereNumber('booking');

    Route::get('bookings/{booking}/payment', [BookingController::class, 'payment'])
        ->name('bookings.payment')
        ->whereNumber('booking');

    Route::post('bookings/{booking}/pay', [BookingController::class, 'pay'])
        ->name('bookings.pay')
        ->whereNumber('booking');

    



    Route::match(['post', 'patch', 'delete'], 'bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->name('bookings.cancel')
        ->whereNumber('booking');

    Route::delete('bookings/{booking}', [BookingController::class, 'cancel'])
        ->name('bookings.destroy')
        ->whereNumber('booking');

    


    Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('profile/bookings', [ProfileController::class, 'index'])->name('profile.bookings');
});
