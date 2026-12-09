<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BedSlotController;
use App\Http\Controllers\DormBuildingController;
use App\Http\Controllers\DormContractController;
use App\Http\Controllers\DormitoryController;
use App\Http\Controllers\DormRoomController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', [DormitoryController::class, 'dashboard'])->name('dormitory.dashboard');
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::resource('students', StudentController::class)
        ->except(['show', 'destroy'])
        ->names('dormitory.students');
    Route::post('students/{student}/archive', [StudentController::class, 'archive'])
        ->name('dormitory.students.archive');
    Route::post('students/{student}/restore', [StudentController::class, 'restore'])
        ->name('dormitory.students.restore');
    Route::resource('buildings', DormBuildingController::class)
        ->except(['show', 'destroy'])
        ->parameters(['buildings' => 'building'])
        ->names('dormitory.buildings');
    Route::post('buildings/{building}/archive', [DormBuildingController::class, 'archive'])
        ->name('dormitory.buildings.archive');
    Route::post('buildings/{building}/restore', [DormBuildingController::class, 'restore'])
        ->name('dormitory.buildings.restore');
    Route::resource('rooms', DormRoomController::class)
        ->except(['show', 'destroy'])
        ->parameters(['rooms' => 'room'])
        ->names('dormitory.rooms');
    Route::post('rooms/{room}/archive', [DormRoomController::class, 'archive'])
        ->name('dormitory.rooms.archive');
    Route::post('rooms/{room}/restore', [DormRoomController::class, 'restore'])
        ->name('dormitory.rooms.restore');
    Route::resource('bed-slots', BedSlotController::class)
        ->except(['show', 'destroy'])
        ->parameters(['bed-slots' => 'bedSlot'])
        ->names('dormitory.bed-slots');
    Route::post('bed-slots/{bedSlot}/archive', [BedSlotController::class, 'archive'])
        ->name('dormitory.bed-slots.archive');
    Route::post('bed-slots/{bedSlot}/restore', [BedSlotController::class, 'restore'])
        ->name('dormitory.bed-slots.restore');
    Route::resource('contracts', DormContractController::class)
        ->except(['show', 'destroy'])
        ->parameters(['contracts' => 'contract'])
        ->names('dormitory.contracts');
    Route::post('contracts/{contract}/archive', [DormContractController::class, 'archive'])
        ->name('dormitory.contracts.archive');
    Route::post('contracts/{contract}/restore', [DormContractController::class, 'restore'])
        ->name('dormitory.contracts.restore');
});
