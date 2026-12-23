<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AtsScoreController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CoverLetterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobChatController;
use App\Http\Controllers\JobSearchController;
use App\Http\Controllers\LlmSettingsController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\SyncTokenController;
use App\Http\Controllers\TailoredResumeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');

    Route::middleware('throttle:6,1')->group(function (): void {
        Route::post('register', [RegisteredUserController::class, 'store']);
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
    });
});

Route::middleware(['auth', 'auth.session'])->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('job-search', [JobSearchController::class, 'index'])->name('job-search.index');
    Route::post('job-search', [JobSearchController::class, 'store'])->name('job-search.store');
    Route::put('job-search/career-pages', [JobSearchController::class, 'updateCareerPages'])->name('job-search.career-pages.update');
    Route::post('job-search/{candidate}/analyse', [JobSearchController::class, 'analyse'])->name('job-search.analyse');

    Route::resource('analyses', AnalysisController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::post('analyses/{analysis}/reanalyse', [AnalysisController::class, 'reanalyse'])
        ->name('analyses.reanalyse');
    Route::patch('analyses/{analysis}/title', [AnalysisController::class, 'updateTitle'])
        ->name('analyses.title.update');

    Route::post('analyses/{analysis}/tailored-resume', [TailoredResumeController::class, 'store'])
        ->name('analyses.tailored-resume.store');
    Route::get('analyses/{analysis}/tailored-resume', [TailoredResumeController::class, 'show'])
        ->name('analyses.tailored-resume.show');
    Route::patch('analyses/{analysis}/tailored-resume', [TailoredResumeController::class, 'update'])
        ->name('analyses.tailored-resume.update');
    Route::get('analyses/{analysis}/tailored-resume/download/{format}', [TailoredResumeController::class, 'download'])
        ->whereIn('format', ['txt', 'docx', 'pdf'])
        ->name('analyses.tailored-resume.download');
    Route::delete('analyses/{analysis}/tailored-resume', [TailoredResumeController::class, 'destroy'])
        ->name('analyses.tailored-resume.destroy');

    Route::post('analyses/{analysis}/tailored-resume/ats-score', [AtsScoreController::class, 'store'])
        ->name('analyses.tailored-resume.ats-score.store');
    Route::delete('analyses/{analysis}/tailored-resume/ats-score', [AtsScoreController::class, 'destroy'])
        ->name('analyses.tailored-resume.ats-score.destroy');

    Route::post('analyses/{analysis}/chat', [JobChatController::class, 'store'])
        ->name('analyses.chat.store');
    Route::delete('analyses/{analysis}/chat', [JobChatController::class, 'destroy'])
        ->name('analyses.chat.destroy');

    Route::post('analyses/{analysis}/cover-letter', [CoverLetterController::class, 'store'])
        ->name('analyses.cover-letter.store');
    Route::get('analyses/{analysis}/cover-letter', [CoverLetterController::class, 'show'])
        ->name('analyses.cover-letter.show');
    Route::patch('analyses/{analysis}/cover-letter', [CoverLetterController::class, 'update'])
        ->name('analyses.cover-letter.update');
    Route::post('analyses/{analysis}/cover-letter/revise', [CoverLetterController::class, 'revise'])
        ->name('analyses.cover-letter.revise');
    Route::get('analyses/{analysis}/cover-letter/download/{format}', [CoverLetterController::class, 'download'])
        ->whereIn('format', ['txt', 'docx', 'pdf'])
        ->name('analyses.cover-letter.download');
    Route::delete('analyses/{analysis}/cover-letter', [CoverLetterController::class, 'destroy'])
        ->name('analyses.cover-letter.destroy');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('profile/resume', [ResumeController::class, 'store'])->name('profile.resume.store');
    Route::delete('profile/resume', [ResumeController::class, 'destroy'])->name('profile.resume.destroy');
    Route::post('profile/autofill', [ResumeController::class, 'autofill'])->name('profile.autofill');

    Route::get('settings', [LlmSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [LlmSettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/test', [LlmSettingsController::class, 'test'])->name('settings.test');

    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');

    Route::post('settings/sync-token', [SyncTokenController::class, 'store'])->name('settings.sync-token.store');
    Route::delete('settings/sync-token', [SyncTokenController::class, 'destroy'])->name('settings.sync-token.destroy');
});
