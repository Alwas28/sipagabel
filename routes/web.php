<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PendingApprovalController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('masuk', [LoginController::class, 'create'])->name('login');
    Route::post('masuk', [LoginController::class, 'store'])->name('login.store');
    Route::get('daftar', [RegisterController::class, 'create'])->name('register');
    Route::get('lupa-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');

    Route::middleware('throttle:account-forms')->group(function () {
        Route::post('daftar', [RegisterController::class, 'store'])->name('register.store');
        Route::post('lupa-password', [ForgotPasswordController::class, 'store'])->name('password.email');
        Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('menunggu-verifikasi', PendingApprovalController::class)->name('approval.pending');

    Route::middleware('approved')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('akun/password', [PasswordController::class, 'edit'])->name('account.password.edit');
        Route::put('akun/password', [PasswordController::class, 'update'])
            ->middleware('throttle:account-forms')
            ->name('account.password.update');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::resource('users', UserController::class)->except('show');
            Route::post('users/{user}/approval', [UserApprovalController::class, 'store'])->name('users.approval.store');
            Route::delete('users/{user}/approval', [UserApprovalController::class, 'destroy'])->name('users.approval.destroy');
        });
    });
});
