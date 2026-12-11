<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilkanLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::view('/pos', 'placeholder', [
        'judul' => 'POS Kasir',
        'deskripsi' => 'Halaman kasir untuk menerima pesanan, pembayaran, dan sesi kas.',
    ])->middleware('role:kasir,owner')->name('pos.index');

    Route::view('/dapur', 'placeholder', [
        'judul' => 'Layar Dapur & Barista',
        'deskripsi' => 'Layar antrean tiket pesanan untuk stasiun Barista dan Kitchen.',
    ])->middleware('role:barista,kitchen,owner')->name('dapur.index');

    Route::view('/antar', 'placeholder', [
        'judul' => 'Antrean Antar Pramusaji',
        'deskripsi' => 'Daftar pesanan siap antar ke meja pelanggan.',
    ])->middleware('role:pramusaji,owner')->name('antar.index');

    Route::view('/bukti', 'placeholder', [
        'judul' => 'Unggah Bukti Transfer',
        'deskripsi' => 'Halaman HP Kasir untuk mengunggah bukti pembayaran transfer.',
    ])->middleware('role:bukti,kasir,owner')->name('bukti.index');

    Route::view('/owner/dashboard', 'placeholder', [
        'judul' => 'Dashboard Owner',
        'deskripsi' => 'Ringkasan operasional, laporan, dan pengaturan Menu Teras.',
    ])->middleware('role:owner')->name('owner.dashboard');

    Route::view('/checklist', 'placeholder', [
        'judul' => 'Checklist Tugas',
        'deskripsi' => 'Daftar tugas operasional harian, pekanan, bulanan, dan per sewa.',
    ])->middleware('role:pegawai,ob,villa,owner,kasir,bukti,barista,kitchen,pramusaji')->name('checklist.index');

    Route::view('/villa', 'placeholder', [
        'judul' => 'Modul Villa',
        'deskripsi' => 'Pengelolaan sewa tempat dan operasional unit villa.',
    ])->middleware('can:akses-villa')->name('villa.index');

    Route::prefix('owner/akun')
        ->middleware('can:owner-utama')
        ->name('akun.')
        ->group(function () {
            Route::get('/', [AkunController::class, 'index'])->name('index');
            Route::get('/buat', [AkunController::class, 'create'])->name('create');
            Route::post('/', [AkunController::class, 'store'])->name('store');
            Route::get('/{pengguna}/ubah', [AkunController::class, 'edit'])->name('edit');
            Route::put('/{pengguna}', [AkunController::class, 'update'])->name('update');
            Route::patch('/{pengguna}/status', [AkunController::class, 'toggleAktif'])->name('toggle-aktif');
            Route::get('/{pengguna}/pin', [AkunController::class, 'lihatPin'])->name('pin');
        });
});
