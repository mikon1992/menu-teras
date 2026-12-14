<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AntarController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuktiTransferController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\DapurController;
use App\Http\Controllers\DashboardOwnerController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KelolaMenuController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MenuPublikController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PesananPublikController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\SewaController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\VillaController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:publik-baca')->group(function () {
    Route::get('/', [MenuPublikController::class, 'index'])->name('home');
    Route::post('/masukan', [MenuPublikController::class, 'simpanMasukan'])->name('publik.masukan.store');
});

Route::post('/pesan', [PesananPublikController::class, 'store'])
    ->middleware('throttle:pesanan-ubah')
    ->name('publik.pesanan.store');
Route::get('/pesanan/{tokenPublik}', [PesananPublikController::class, 'show'])
    ->middleware('throttle:publik-baca')
    ->name('publik.pesanan.show');
Route::get('/pesanan/{tokenPublik}/status', [PesananPublikController::class, 'status'])
    ->middleware('throttle:publik-status')
    ->name('publik.pesanan.status');
Route::put('/pesanan/{tokenPublik}', [PesananPublikController::class, 'update'])
    ->middleware('throttle:pesanan-ubah')
    ->name('publik.pesanan.update');
Route::post('/pesanan/{tokenPublik}/batal', [PesananPublikController::class, 'batal'])
    ->middleware('throttle:pesanan-ubah')
    ->name('publik.pesanan.batal');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilkanLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::prefix('pos')
        ->middleware('role:kasir,owner')
        ->name('pos.')
        ->group(function () {
            Route::get('/', [PosController::class, 'index'])->name('index');
            Route::post('/pesanan', [PosController::class, 'store'])->name('store');
            Route::get('/scan', [PosController::class, 'scan'])->name('scan');
            Route::post('/scan/kode', [PosController::class, 'cariDenganKode'])->name('scan.kode');
            Route::get('/scan/{tokenPublik}', [PosController::class, 'scanToken'])->name('scan.token');
            Route::get('/pembayaran/{tokenPublik}', [PosController::class, 'tampilkanPembayaran'])->name('bayar.show');
            Route::get('/pesanan/{pesanan}/ubah', [PosController::class, 'edit'])->name('pesanan.edit');
            Route::put('/pesanan/{pesanan}', [PosController::class, 'update'])->name('pesanan.update');
            Route::post('/pesanan/{pesanan}/batal', [PosController::class, 'batal'])->name('pesanan.batal');
            Route::post('/pesanan/{pesanan}/bayar', [PosController::class, 'bayar'])->name('pesanan.bayar');
            Route::patch('/menu/{menuItem}/sold-out', [PosController::class, 'toggleSoldOut'])->name('menu.sold-out');
        });

    Route::prefix('pos/kas')
        ->middleware('role:kasir,owner')
        ->name('kas.')
        ->group(function () {
            Route::get('/', [KasController::class, 'index'])->name('index');
            Route::post('/buka', [KasController::class, 'buka'])->name('buka');
            Route::post('/{sesiKas}/tutup', [KasController::class, 'tutup'])->name('tutup');
        });

    Route::prefix('owner/menu')
        ->middleware('role:owner')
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
            Route::post('/item/{menuItem}/varian', [KelolaMenuController::class, 'storeVarian'])->name('varian.store');
            Route::put('/varian/{varian}', [KelolaMenuController::class, 'updateVarian'])->name('varian.update');
            Route::delete('/varian/{varian}', [KelolaMenuController::class, 'destroyVarian'])->name('varian.destroy');
        });

    Route::prefix('owner/keuangan')
        ->middleware('role:owner')
        ->name('keuangan.')
        ->group(function () {
            Route::get('/', [KeuanganController::class, 'index'])->name('index');
            Route::post('/', [KeuanganController::class, 'store'])->name('store');
            Route::post('/{transaksiKeuangan}/void', [KeuanganController::class, 'void'])->name('void');
        });

    Route::prefix('owner/stok')
        ->middleware('role:owner')
        ->name('stok.')
        ->group(function () {
            Route::get('/', [StokController::class, 'index'])->name('index');
            Route::post('/bahan', [StokController::class, 'storeBahan'])->name('bahan.store');
            Route::put('/bahan/{bahan}', [StokController::class, 'updateBahan'])->name('bahan.update');
            Route::delete('/bahan/{bahan}', [StokController::class, 'destroyBahan'])->name('bahan.destroy');
            Route::post('/bahan/{bahan}/masuk', [StokController::class, 'stokMasuk'])->name('bahan.masuk');
            Route::post('/bahan/{bahan}/koreksi', [StokController::class, 'koreksiStok'])->name('bahan.koreksi');
            Route::post('/resep/{menuItem}', [StokController::class, 'simpanResep'])->name('resep.store');
            Route::delete('/resep/{menuItem}/{bahan}', [StokController::class, 'hapusResep'])->name('resep.destroy');
        });

    Route::prefix('owner/laporan')
        ->middleware('role:owner')
        ->name('laporan.')
        ->group(function () {
            Route::get('/', [LaporanController::class, 'index'])->name('index');
            Route::get('/laba-rugi/pdf', [LaporanController::class, 'labaRugiPdf'])->name('laba-rugi.pdf');
            Route::get('/laba-rugi/excel', [LaporanController::class, 'labaRugiExcel'])->name('laba-rugi.excel');
            Route::get('/arus-kas/pdf', [LaporanController::class, 'arusKasPdf'])->name('arus-kas.pdf');
            Route::get('/arus-kas/excel', [LaporanController::class, 'arusKasExcel'])->name('arus-kas.excel');
            Route::get('/analitik/pdf', [LaporanController::class, 'analitikPdf'])->name('analitik.pdf');
            Route::get('/analitik/excel', [LaporanController::class, 'analitikExcel'])->name('analitik.excel');
            Route::get('/selisih-kas/excel', [LaporanController::class, 'selisihKasExcel'])->name('selisih-kas.excel');
            Route::get('/stok-hpp/excel', [LaporanController::class, 'stokHppExcel'])->name('stok-hpp.excel');
        });

    Route::prefix('owner/pengaturan')
        ->middleware('role:owner')
        ->name('pengaturan.')
        ->group(function () {
            Route::get('/', [PengaturanController::class, 'index'])->name('index');
            Route::put('/', [PengaturanController::class, 'update'])->name('update');
        });

    Route::prefix('owner/log')
        ->middleware('role:owner')
        ->name('log.')
        ->group(function () {
            Route::get('/', [LogController::class, 'index'])->name('index');
            Route::get('/pesanan/{pesanan}', [LogController::class, 'timeline'])->name('timeline');
            Route::put('/ambang', [LogController::class, 'updateAmbang'])->name('ambang');
            Route::post('/pesanan/{pesanan}/void', [LogController::class, 'voidPesanan'])->name('void');
        });

    Route::prefix('dapur')
        ->middleware('role:barista,kitchen,owner')
        ->name('dapur.')
        ->group(function () {
            Route::get('/', [DapurController::class, 'index'])->name('index');
            Route::get('/tiket', [DapurController::class, 'tiketJson'])->name('tiket');
            Route::post('/tiket/{tiket}/status', [DapurController::class, 'ubahStatus'])->name('tiket.status');
        });

    Route::prefix('antar')
        ->middleware('role:pramusaji,owner')
        ->name('antar.')
        ->group(function () {
            Route::get('/', [AntarController::class, 'index'])->name('index');
            Route::get('/tiket', [AntarController::class, 'tiketJson'])->name('tiket');
            Route::post('/tiket/{tiket}/diantar', [AntarController::class, 'tandaiDiantar'])->name('tiket.diantar');
        });

    Route::prefix('bukti')
        ->middleware('role:bukti,kasir,owner')
        ->name('bukti.')
        ->group(function () {
            Route::get('/', [BuktiTransferController::class, 'index'])->name('index');
            Route::post('/', [BuktiTransferController::class, 'store'])->name('store');
            Route::get('/{buktiTransfer}/file', [BuktiTransferController::class, 'lihatFile'])->name('file');
        });

    Route::get('/owner/dashboard', [DashboardOwnerController::class, 'index'])
        ->middleware('role:owner')
        ->name('owner.dashboard');

    Route::prefix('checklist')
        ->middleware('role:pegawai,ob,villa,owner,kasir,bukti,barista,kitchen,pramusaji')
        ->name('checklist.')
        ->group(function () {
            Route::get('/', [ChecklistController::class, 'index'])->name('index');
            Route::post('/tugas', [ChecklistController::class, 'storeTugas'])->middleware('role:owner,kasir')->name('tugas.store');
            Route::delete('/tugas/{tugas}', [ChecklistController::class, 'destroyTugas'])->middleware('role:owner')->name('tugas.destroy');
            Route::post('/tugas/{tugas}/centang', [ChecklistController::class, 'centang'])->name('tugas.centang');
            Route::post('/kerusakan', [ChecklistController::class, 'storeKerusakan'])->name('kerusakan.store');
            Route::patch('/kerusakan/{laporanKerusakan}/status', [ChecklistController::class, 'updateStatusKerusakan'])->middleware('role:owner')->name('kerusakan.status');
        });

    Route::prefix('sewa')
        ->middleware('role:kasir,owner')
        ->name('sewa.')
        ->group(function () {
            Route::get('/', [SewaController::class, 'index'])->name('index');
            Route::post('/', [SewaController::class, 'store'])->name('store');
        });

    Route::prefix('villa')
        ->middleware('can:akses-villa')
        ->name('villa.')
        ->group(function () {
            Route::get('/', [VillaController::class, 'index'])->name('index');
            Route::post('/tugas', [VillaController::class, 'storeTugas'])->middleware('role:owner')->name('tugas.store');
            Route::delete('/tugas/{tugas}', [VillaController::class, 'destroyTugas'])->middleware('role:owner')->name('tugas.destroy');
            Route::post('/tugas/{tugas}/centang', [VillaController::class, 'centang'])->middleware('role:villa,owner')->name('tugas.centang');
        });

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
