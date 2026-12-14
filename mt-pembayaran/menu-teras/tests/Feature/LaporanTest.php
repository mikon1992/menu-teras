<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberDana;
use App\Enums\SumberPesanan;
use App\Models\Bahan;
use App\Models\BuktiTransfer;
use App\Models\ItemPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\TransaksiKeuangan;
use App\Services\CashService;
use App\Services\OrderService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $kasir;

    private Meja $meja;

    private MenuItem $kopi;

    private Bahan $biji;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);

        $this->owner = Pengguna::create([
            'nama' => 'Owner Laporan',
            'username' => 'owner_rpt',
            'role' => Role::Owner,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Laporan',
            'username' => 'kasir_rpt',
            'role' => Role::Kasir,
            'pin' => '2345',
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '8', 'kode_qr' => 'QR-MEJA-08']);

        $kategori = KategoriMenu::create(['nama' => 'Minuman', 'urutan' => 1]);
        $this->kopi = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Teras',
            'harga' => 25000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->biji = Bahan::create([
            'nama' => 'Biji Kopi',
            'satuan' => 'gram',
            'stok' => 500,
            'stok_minimum' => 100,
            'harga_satuan' => 300,
        ]);

        // HPP per porsi = 20 * 300 = 6.000
        $this->kopi->bahan()->syncWithoutDetaching([
            $this->biji->id => ['jumlah_pakai' => 20],
        ]);
    }

    public function test_ac31_hanya_owner_dapat_akses_laporan_dan_role_lain_403_tercatat(): void
    {
        $this->actingAs($this->kasir)
            ->get(route('laporan.index'))
            ->assertForbidden();

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'akses_ditolak',
            'pengguna_id' => $this->kasir->id,
        ]);

        $this->actingAs($this->owner)
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertSee('RPT-01 Laba-Rugi');
    }

    public function test_ac32_angka_laba_rugi_perbandingan_proporsional_dan_ekspor_pdf_excel(): void
    {
        $orderService = app(OrderService::class);
        $reportService = app(ReportService::class);

        // Periode ini: 2026-12-10 s.d. 2026-12-11 (2 hari)
        // Periode pembanding proporsional (2 hari sebelumnya): 2026-12-08 s.d. 2026-12-09
        $tglIni = CarbonImmutable::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta');
        $tglSebelum = CarbonImmutable::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta');

        // 1) Pesanan lunas non-uji di periode ini: 4 porsi x 25.000 = 100.000, HPP = 4 x 6.000 = 24.000
        $pIni = $orderService->buat($this->meja, 'Tamu Ini', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 4],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pIni, MetodeBayar::Tunai, $this->kasir);
        Pesanan::whereKey($pIni->id)->update(['created_at' => $tglIni, 'updated_at' => $tglIni]);

        // 2) Pesanan uji (is_uji = true) -> harus DIABAIKAN
        $pUji = $orderService->buat($this->meja, 'Tamu Uji', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 10],
        ], SumberPesanan::Kasir, $this->kasir, isUji: true);
        $orderService->catatPembayaran($pUji, MetodeBayar::Tunai, $this->kasir);
        Pesanan::whereKey($pUji->id)->update(['created_at' => $tglIni, 'updated_at' => $tglIni]);

        // 3) Pengeluaran operasional periode ini: 15.000; HPP di transaksi_keuangan (tidak dihitung ganda!); Void (diabaikan!)
        $trxOp = TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Pengeluaran,
            'sumber_dana' => SumberDana::RekeningBank,
            'jumlah' => 15000,
            'keterangan' => 'Listrik',
            'dicatat_oleh' => $this->owner->id,
            'is_uji' => false,
        ]);
        TransaksiKeuangan::whereKey($trxOp->id)->update(['created_at' => $tglIni]);

        $trxHpp = TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Hpp,
            'sumber_dana' => SumberDana::RekeningBank,
            'jumlah' => 99000,
            'keterangan' => 'Beli stok kopi',
            'dicatat_oleh' => $this->owner->id,
            'is_uji' => false,
        ]);
        TransaksiKeuangan::whereKey($trxHpp->id)->update(['created_at' => $tglIni]);

        $trxVoid = TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Pengeluaran,
            'sumber_dana' => SumberDana::RekeningBank,
            'jumlah' => 88000,
            'keterangan' => 'Void',
            'dicatat_oleh' => $this->owner->id,
            'is_uji' => false,
            'dibatalkan_pada' => now(),
            'alasan_void' => 'Salah',
        ]);
        TransaksiKeuangan::whereKey($trxVoid->id)->update(['created_at' => $tglIni]);

        // 4) Pesanan lunas di periode sebelumnya (2026-12-08): 2 porsi x 25.000 = 50.000, HPP = 12.000, Pengeluaran = 8.000 -> Laba = 30.000
        $pSebelum = Pesanan::create([
            'nomor_pesanan' => 'ORD-0099',
            'meja_id' => $this->meja->id,
            'nama_pemesan' => 'Tamu Lalu',
            'sumber' => SumberPesanan::Kasir,
            'status' => StatusPesanan::Selesai,
            'status_bayar' => StatusBayar::Lunas,
            'metode_bayar' => MetodeBayar::Transfer,
            'total' => 50000,
            'dibuat_oleh' => $this->kasir->id,
            'is_uji' => false,
        ]);
        ItemPesanan::create([
            'pesanan_id' => $pSebelum->id,
            'menu_item_id' => $this->kopi->id,
            'nama_item' => $this->kopi->nama,
            'jumlah' => 2,
            'harga_satuan' => 25000,
        ]);
        Pesanan::whereKey($pSebelum->id)->update(['created_at' => $tglSebelum, 'updated_at' => $tglSebelum]);
        BuktiTransfer::create([
            'pesanan_id' => $pSebelum->id,
            'path_file' => 'bukti-transfer/ord-0099.jpg',
            'diunggah_oleh' => $this->kasir->id,
        ]);

        $trxSebelum = TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Pengeluaran,
            'sumber_dana' => SumberDana::RekeningBank,
            'jumlah' => 8000,
            'keterangan' => 'Air galon',
            'dicatat_oleh' => $this->owner->id,
            'is_uji' => false,
        ]);
        TransaksiKeuangan::whereKey($trxSebelum->id)->update(['created_at' => $tglSebelum]);

        // Uji RPT-01 Laba-Rugi:
        // Periode ini: Pendapatan 100.000 - HPP 24.000 - Pengeluaran 15.000 = Laba 61.000
        // Periode sebelum (2 hari sama persis): Pendapatan 50.000 - HPP 12.000 - Pengeluaran 8.000 = Laba 30.000
        // Selisih laba = +31.000
        $labaRugi = $reportService->labaRugi('2026-12-10', '2026-12-11');

        $this->assertSame(2, $labaRugi['jumlah_hari']);
        $this->assertSame('2026-12-08', $labaRugi['sebelum_mulai']);
        $this->assertSame('2026-12-09', $labaRugi['sebelum_selesai']);
        $this->assertSame(100000, $labaRugi['periode_ini']['pendapatan']);
        $this->assertSame(24000, $labaRugi['periode_ini']['hpp']);
        $this->assertSame(15000, $labaRugi['periode_ini']['pengeluaran']);
        $this->assertSame(61000, $labaRugi['periode_ini']['laba_bersih']);
        $this->assertSame(30000, $labaRugi['periode_sebelum']['laba_bersih']);
        $this->assertSame(31000, $labaRugi['selisih_laba']);

        // Uji RPT-02 Arus Kas
        $arusKas = $reportService->arusKas('2026-12-10', '2026-12-11');
        $this->assertCount(2, $arusKas['baris']);
        $this->assertSame(100000, $arusKas['baris'][0]['laci_akhir']);

        // Uji RPT-03 Analitik Penjualan (jam ramai WIB 14:00)
        $analitik = $reportService->analitikPenjualan('2026-12-10', '2026-12-11');
        $this->assertSame('Kopi Teras', $analitik['menu_terlaris'][0]['nama_item']);
        $this->assertSame(4, $analitik['menu_terlaris'][0]['jumlah']);
        $jam14 = collect($analitik['jam_ramai'])->firstWhere('jam', '14:00');
        $this->assertSame(1, $jam14['jumlah_pesanan']);

        // Uji RPT-04 Selisih Kas & RPT-05 Stok HPP Bahan
        $sesi = app(CashService::class)->buka(100000, $this->kasir);
        app(CashService::class)->tutup($sesi, 95000, $this->kasir);
        $selisih = $reportService->riwayatSelisihKas(now()->toDateString(), now()->toDateString());
        $this->assertCount(1, $selisih['baris']);
        $this->assertSame(-5000, $selisih['baris'][0]['selisih']);
        $this->assertSame('minus', $selisih['baris'][0]['status_selisih']);

        $stokHpp = $reportService->stokDanHppBahan();
        $this->assertCount(1, $stokHpp['baris']);

        // Uji semua endpoint PDF dan Excel mengembalikan 200 OK
        $q = ['tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-11'];
        $this->actingAs($this->owner)->get(route('laporan.laba-rugi.pdf', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.laba-rugi.excel', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.arus-kas.pdf', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.arus-kas.excel', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.analitik.pdf', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.analitik.excel', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.selisih-kas.excel', $q))->assertOk();
        $this->actingAs($this->owner)->get(route('laporan.stok-hpp.excel'))->assertOk();
    }
}
