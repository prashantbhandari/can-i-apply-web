<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\LlmSettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResumeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/analyses/create');

Route::resource('analyses', AnalysisController::class)
    ->only(['index', 'create', 'store', 'show', 'destroy']);
Route::post('analyses/{analysis}/reanalyse', [AnalysisController::class, 'reanalyse'])
    ->name('analyses.reanalyse');

Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

Route::post('profile/resume', [ResumeController::class, 'store'])->name('profile.resume.store');
Route::delete('profile/resume', [ResumeController::class, 'destroy'])->name('profile.resume.destroy');
Route::post('profile/autofill', [ResumeController::class, 'autofill'])->name('profile.autofill');

Route::get('settings', [LlmSettingsController::class, 'edit'])->name('settings.edit');
Route::put('settings', [LlmSettingsController::class, 'update'])->name('settings.update');
Route::post('settings/test', [LlmSettingsController::class, 'test'])->name('settings.test');
