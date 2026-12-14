<?php

use App\Http\Controllers\KelolaMenuController;
use App\Http\Controllers\MejaController;
use App\Http\Controllers\MenuPublikController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/', [MenuPublikController::class, 'index'])->name('home');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::middleware('role:owner')
        ->prefix('owner/menu')
        ->name('menu.')
        ->group(function () {
            Route::get('/', [KelolaMenuController::class, 'index'])->name('index');
            Route::put('/jam-buka', [KelolaMenuController::class, 'updateJamBuka'])->name('jam-buka');
            Route::post('/kategori', [KelolaMenuController::class, 'storeKategori'])->name('kategori.store');
            Route::put('/kategori/{kategori}', [KelolaMenuController::class, 'updateKategori'])->name('kategori.update');
            Route::delete('/kategori/{kategori}', [KelolaMenuController::class, 'destroyKategori'])->name('kategori.destroy');
            Route::post('/item', [KelolaMenuController::class, 'storeItem'])->name('item.store');
            Route::put('/item/{menuItem}', [KelolaMenuController::class, 'updateItem'])->name('item.update');
            Route::delete('/item/{menuItem}', [KelolaMenuController::class, 'destroyItem'])->name('item.destroy');
            Route::patch('/item/{menuItem}/aktif', [KelolaMenuController::class, 'toggleAktif'])->name('item.toggle-aktif');
            Route::patch('/item/{menuItem}/habis', [KelolaMenuController::class, 'toggleHabis'])->name('item.toggle-habis');
            Route::post('/item/{menuItem}/duplikat', [KelolaMenuController::class, 'duplikasiItem'])->name('item.duplikasi');
            Route::post('/item/{menuItem}/varian', [KelolaMenuController::class, 'storeVarian'])->name('varian.store');
            Route::put('/varian/{varian}', [KelolaMenuController::class, 'updateVarian'])->name('varian.update');
            Route::delete('/varian/{varian}', [KelolaMenuController::class, 'destroyVarian'])->name('varian.destroy');
        });

    Route::middleware('role:owner')
        ->prefix('owner/meja')
        ->name('meja.')
        ->group(function () {
            Route::get('/', [MejaController::class, 'index'])->name('index');
            Route::post('/', [MejaController::class, 'store'])->name('store');
            Route::get('/cetak', [MejaController::class, 'cetak'])->name('cetak');
            Route::put('/{meja}', [MejaController::class, 'update'])->name('update');
            Route::delete('/{meja}', [MejaController::class, 'destroy'])->name('destroy');
            Route::post('/{meja}/regenerate', [MejaController::class, 'regenerate'])->name('regenerate');
            Route::get('/{meja}/qr', [MejaController::class, 'qr'])->name('qr');
        });
});
