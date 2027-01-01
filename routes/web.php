<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DecisionConfigController;
use App\Http\Controllers\Admin\InstrumentController;
use App\Http\Controllers\Admin\InstrumentMainDataController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FillController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\InstitutionMergeController;
use App\Http\Controllers\PendingApprovalController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\QuestionnaireMemberController;
use App\Http\Controllers\QuestionnaireQrController;
use App\Http\Controllers\QuestionnaireReportController;
use App\Http\Controllers\QuestionnaireStatusController;
use App\Http\Controllers\QuestionnaireTrialController;
use App\Http\Controllers\RespondentController;
use App\Http\Controllers\RespondentReopenController;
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
            Route::get('qr', [QuestionnaireQrController::class, 'show'])->name('qr');
            Route::get('qr/unduh', [QuestionnaireQrController::class, 'download'])->name('qr.download');
            Route::post('anggota', [QuestionnaireMemberController::class, 'store'])->name('members.store');
            Route::delete('anggota/{member}', [QuestionnaireMemberController::class, 'destroy'])->name('members.destroy');
        });

        Route::resource('sekolah-kampus', InstitutionController::class)->except('show')->names('institutions')->parameters(['sekolah-kampus' => 'institution']);
        Route::post('sekolah-kampus/{institution}/gabung', [InstitutionMergeController::class, 'store'])->name('institutions.merge');

        Route::middleware('can:view-respondents')->prefix('responden')->name('respondents.')->group(function () {
            Route::get('/', [RespondentController::class, 'index'])->name('index');
            Route::get('{responseSession:code}', [RespondentController::class, 'show'])->name('show');
            Route::post('{responseSession:code}/buka-ulang', [RespondentReopenController::class, 'store'])->name('reopen');
        });

        Route::middleware('can:export-data')->group(function () {
            Route::get('ekspor', [ExportController::class, 'index'])->name('exports.index');
            Route::post('ekspor', [ExportController::class, 'store'])->name('exports.store');
        });

        Route::middleware('can:view-archive')->group(function () {
            Route::get('arsip', [ArchiveController::class, 'index'])->name('archive.index');
            Route::post('arsip/ekspor', [ArchiveController::class, 'export'])->name('archive.export');
        });

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::middleware('can:manage-instruments')->group(function () {
                Route::resource('instrumen', InstrumentController::class)->except(['create', 'edit'])->names('instruments')->parameters(['instrumen' => 'instrument']);
                Route::post('instrumen/{instrument}/rilis', [InstrumentController::class, 'release'])->name('instruments.release');
                Route::put('instrumen/{instrument}/data-utama', [InstrumentMainDataController::class, 'update'])->name('instruments.main-data');
                Route::post('parameter', [DecisionConfigController::class, 'store'])->name('decision-configs.store');
                Route::post('parameter/{config}/aktif', [DecisionConfigController::class, 'activate'])->name('decision-configs.activate');
            });
            Route::get('log-aktivitas', ActivityLogController::class)->middleware('can:view-activity-log')->name('activity-log.index');

            Route::resource('roles', RoleController::class)->except('show');

            Route::resource('users', UserController::class)->except('show');
            Route::post('users/{user}/approval', [UserApprovalController::class, 'store'])->name('users.approval.store');
            Route::delete('users/{user}/approval', [UserApprovalController::class, 'destroy'])->name('users.approval.destroy');
        });
    });
});
