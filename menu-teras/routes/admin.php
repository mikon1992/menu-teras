<?php

use App\Http\Controllers\DataUjiController;
use Illuminate\Support\Facades\Route;

Route::prefix('owner')
    ->middleware(['auth', 'aktif', 'can:owner-utama'])
    ->group(function (): void {
        Route::get('/data-uji', [DataUjiController::class, 'index'])->name('data-uji.index');
        Route::post('/data-uji', [DataUjiController::class, 'hapus'])->name('data-uji.hapus');
    });
