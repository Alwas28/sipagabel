<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\RolePermissionController;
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

        // Placeholder pages, replaced by real controllers as each stage is built.
        Route::view('kuesioner', 'coming-soon', [
            'title' => 'Kuesioner',
            'description' => 'Membuat kuesioner per sekolah atau kampus dan membagikan tautannya.',
            'features' => ['Draf, uji coba, aktifkan, dan tutup kuesioner', 'Tautan pendek untuk responden', 'Daftar kelas/angkatan', 'Mengundang peneliti lain'],
        ])->middleware('can:manage-questionnaires')->name('questionnaires.index');
        Route::view('responden', 'coming-soon', [
            'title' => 'Responden',
            'description' => 'Melihat pengisian dan hasil responden dari kuesioner Anda.',
            'features' => ['Profil dan skor Visual, Auditori, Kinestetik', 'Filter kuesioner, kelas/angkatan, dan jenis data', 'Membuka ulang pengisian per NIM/NIS'],
        ])->middleware('can:view-respondents')->name('respondents.index');
        Route::view('sekolah-kampus', 'coming-soon', [
            'title' => 'Sekolah/Kampus',
            'description' => 'Daftar sekolah dan kampus yang dipilih saat membuat kuesioner.',
            'features' => ['Menambah sekolah atau kampus', 'Merapikan dan menggabungkan data ganda (admin)'],
        ])->middleware('can:manage-institutions')->name('institutions.index');
        Route::view('ekspor', 'coming-soon', [
            'title' => 'Ekspor Data',
            'description' => 'Mengunduh data riset tanpa identitas responden.',
            'features' => ['Format CSV dengan 18 jawaban, skor, dan versi instrumen', 'Data uji tidak ikut diekspor', 'Setiap ekspor tercatat di log aktivitas'],
        ])->middleware('can:export-data')->name('exports.index');
        Route::view('arsip', 'coming-soon', [
            'title' => 'Arsip 1.0',
            'description' => 'Data kuesioner versi lama, hanya untuk dibaca.',
            'features' => ['Melihat dan memfilter data versi 1.0', 'Penanda pengisian ganda', 'Terpisah dari data versi 2.0'],
        ])->middleware('can:view-archive')->name('archive.index');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::view('instrumen', 'coming-soon', [
                'title' => 'Instrumen',
                'description' => 'Mengelola versi pernyataan dan parameter keputusan.',
                'features' => ['18 pernyataan per versi', 'Parameter T dan D berversi', 'Versi yang sudah dirilis terkunci'],
            ])->middleware('can:manage-instruments')->name('instruments.index');
            Route::view('log-aktivitas', 'coming-soon', [
                'title' => 'Log Aktivitas',
                'description' => 'Catatan tindakan penting di aplikasi.',
                'features' => ['Ekspor data', 'Pembukaan identitas responden', 'Pembukaan ulang pengisian'],
            ])->middleware('can:view-activity-log')->name('activity-log.index');
            Route::middleware('can:manage-roles')->group(function () {
                Route::get('role-akses', [RolePermissionController::class, 'edit'])->name('roles.edit');
                Route::put('role-akses', [RolePermissionController::class, 'update'])->name('roles.update');
            });

            Route::resource('users', UserController::class)->except('show');
            Route::post('users/{user}/approval', [UserApprovalController::class, 'store'])->name('users.approval.store');
            Route::delete('users/{user}/approval', [UserApprovalController::class, 'destroy'])->name('users.approval.destroy');
        });
    });
});
