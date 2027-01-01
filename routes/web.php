<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FillController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\InstitutionMergeController;
use App\Http\Controllers\PendingApprovalController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\QuestionnaireMemberController;
use App\Http\Controllers\QuestionnaireReportController;
use App\Http\Controllers\QuestionnaireStatusController;
use App\Http\Controllers\QuestionnaireTrialController;
use App\Http\Controllers\ResultController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Links shared by version 1.0 carry an encrypted id, which always starts with "eyJ".
Route::view('kuesioner/{legacyToken}', 'legacy-closed')->where('legacyToken', 'eyJ.*')->name('legacy.closed');

Route::middleware('throttle:respondents')->group(function () {
    Route::prefix('k/{questionnaire:code}')->name('fill.')->controller(FillController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('mulai', 'start')->name('start');
        Route::post('ulang', 'reset')->name('reset');
        Route::get('identitas', 'editIdentity')->name('identity');
        Route::post('identitas', 'updateIdentity')->name('identity.update');
        Route::get('pernyataan/{page}', 'editStatements')->whereNumber('page')->name('statements');
        Route::post('pernyataan/{page}', 'updateStatements')->whereNumber('page')->name('statements.update');
        Route::get('periksa', 'review')->name('review');
        Route::post('kirim', 'submit')->name('submit');
    });

    Route::get('hasil/{token}', ResultController::class)->name('result.show');
});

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

        Route::resource('kuesioner', QuestionnaireController::class)->names('questionnaires')->parameters(['kuesioner' => 'questionnaire']);
        Route::prefix('kuesioner/{questionnaire}')->name('questionnaires.')->group(function () {
            Route::put('status', [QuestionnaireStatusController::class, 'update'])->name('status');
            Route::post('uji', [QuestionnaireTrialController::class, 'store'])->name('trial');
            Route::get('laporan', QuestionnaireReportController::class)->name('report');
            Route::post('anggota', [QuestionnaireMemberController::class, 'store'])->name('members.store');
            Route::delete('anggota/{member}', [QuestionnaireMemberController::class, 'destroy'])->name('members.destroy');
        });

        Route::resource('sekolah-kampus', InstitutionController::class)->except('show')->names('institutions')->parameters(['sekolah-kampus' => 'institution']);
        Route::post('sekolah-kampus/{institution}/gabung', [InstitutionMergeController::class, 'store'])->name('institutions.merge');

        // Placeholder pages, replaced by real controllers as each stage is built.
        Route::view('responden', 'coming-soon', [
            'title' => 'Responden',
            'description' => 'Melihat pengisian dan hasil responden dari kuesioner Anda.',
            'features' => ['Profil dan skor Visual, Auditori, Kinestetik', 'Filter kuesioner, kelas/angkatan, dan jenis data', 'Membuka ulang pengisian per NIM/NIS'],
        ])->middleware('can:view-respondents')->name('respondents.index');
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
            Route::resource('roles', RoleController::class)->except('show');

            Route::resource('users', UserController::class)->except('show');
            Route::post('users/{user}/approval', [UserApprovalController::class, 'store'])->name('users.approval.store');
            Route::delete('users/{user}/approval', [UserApprovalController::class, 'destroy'])->name('users.approval.destroy');
        });
    });
});
