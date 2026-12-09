<?php

use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

Route::middleware('sync.token')->prefix('sync')->name('sync.')->group(function (): void {
    Route::get('profile', [SyncController::class, 'showProfile'])->name('profile.show');
    Route::put('profile', [SyncController::class, 'updateProfile'])->name('profile.update');
    Route::get('settings', [SyncController::class, 'showSettings'])->name('settings.show');
    Route::post('analyses', [SyncController::class, 'storeAnalysis'])->name('analyses.store');
    Route::put('settings', [SyncController::class, 'updateSettings'])->name('settings.update');
});
