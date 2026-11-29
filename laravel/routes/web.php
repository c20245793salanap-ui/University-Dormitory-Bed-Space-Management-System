<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DormContractController;
use App\Http\Controllers\DormitoryController;
use App\Http\Controllers\DormRoomController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'storeRegistration'])
        ->middleware('throttle:6,1')
        ->name('register.store');
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'requestPasswordReset'])
        ->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPassword'])
        ->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DormitoryController::class, 'index'])->name('home');
    Route::get('/api/home', [DormitoryController::class, 'data'])->name('home.data');
    Route::get('/rooms', [DormitoryController::class, 'rooms'])->name('rooms');
    Route::get('/contracts', [DormitoryController::class, 'contracts'])->name('contracts');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::resource('dorm-rooms', DormRoomController::class)->only(['index', 'create', 'show']);
    Route::resource('dorm-contracts', DormContractController::class)->only(['index', 'create', 'show']);

    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::resource('dorm-rooms', DormRoomController::class)->only(['store', 'update', 'destroy']);
        Route::resource('dorm-contracts', DormContractController::class)->only(['store', 'update', 'destroy']);
    });
});
