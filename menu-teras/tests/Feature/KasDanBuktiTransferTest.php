<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\SumberDana;
use App\Enums\SumberPesanan;
use App\Models\BuktiTransfer;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\SesiKas;
use App\Models\TransaksiKeuangan;
use App\Services\CashService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KasDanBuktiTransferTest extends TestCase
{
    use RefreshDatabase;

    private Meja $meja;

    private MenuItem $menu;

    private Pengguna $kasir;

    private Pengguna $buktiUser;

    private Pengguna $barista;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);

        $kategori = KategoriMenu::create(['nama' => 'Minuman', 'urutan' => 1]);
        $this->menu = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Teras',
            'harga' => 25000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '3', 'kode_qr' => 'QR-MEJA-03']);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Laci',
            'username' => 'kasir_laci',
            'role' => Role::Kasir,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->buktiUser = Pengguna::create([
            'nama' => 'HP Kasir',
            'username' => 'hp_kasir',
            'role' => Role::Bukti,
            'pin' => '2345',
            'aktif' => true,
        ]);

        $this->barista = Pengguna::create([
            'nama' => 'Barista',
            'username' => 'barista_kas',
            'role' => Role::Barista,
            'pin' => '3456',
            'aktif' => true,
        ]);
    }

    public function test_ac10_unggah_bukti_transfer_berhasil_role_bukti_dan_kasir(): void
    {
        Storage::fake('local');

        $orderService = app(OrderService::class);
        $pesanan = $orderService->buat($this->meja, 'Budi', [
            ['menu_item_id' => $this->menu->id, 'jumlah' => 2],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesanan, MetodeBayar::Transfer, $this->kasir);

        // Barista ditolak
        $this->actingAs($this->barista)
            ->get(route('bukti.index'))
            ->assertForbidden();

        // Role bukti berhasil unggah (input huruf kecil dicocokkan case-insensitive)
        $fotoJpg = UploadedFile::fake()->image('struk.jpg', 600, 800);

        $this->actingAs($this->buktiUser)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => strtolower($pesanan->nomor_pesanan),
                'foto' => $fotoJpg,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('bukti.index'));

        $bukti = BuktiTransfer::firstOrFail();
        $this->assertSame($pesanan->id, $bukti->pesanan_id);
        $this->assertSame($this->buktiUser->id, $bukti->diunggah_oleh);
        Storage::disk('local')->assertExists($bukti->path_file);

        // Role kasir juga boleh akses & unggah WebP
        $fotoWebp = UploadedFile::fake()->image('struk.webp', 400, 400);
        $this->actingAs($this->kasir)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'foto' => $fotoWebp,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('bukti.index'));

        $this->assertSame(2, BuktiTransfer::count());
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'unggah_bukti_transfer',
            'entitas' => 'bukti_transfer',
            'entitas_id' => $bukti->id,
        ]);
    }

    public function test_ac12_tolak_unggah_bukti_jika_pesanan_tidak_valid_bukan_transfer_atau_file_tidak_sesuai(): void
    {
        Storage::fake('local');

        $orderService = app(OrderService::class);
        $pesananTunai = $orderService->buat($this->meja, 'Tunai User', [
            ['menu_item_id' => $this->menu->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesananTunai, MetodeBayar::Tunai, $this->kasir);

        $fotoValid = UploadedFile::fake()->image('struk.png');

        // Nomor pesanan tidak ada
        $this->actingAs($this->buktiUser)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => 'ORD-9999',
                'foto' => $fotoValid,
            ])
            ->assertSessionHasErrors('nomor_pesanan');

        // Bukan pesanan transfer
        $this->actingAs($this->buktiUser)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => $pesananTunai->nomor_pesanan,
                'foto' => $fotoValid,
            ])
            ->assertSessionHasErrors('nomor_pesanan');

        // Format file bukan jpg/png/webp
        $filePdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($this->buktiUser)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => $pesananTunai->nomor_pesanan,
                'foto' => $filePdf,
            ])
            ->assertSessionHasErrors('foto');

        // Ukuran > 5 MB (5121 KB)
        $fileBesar = UploadedFile::fake()->image('besar.jpg')->size(5121);
        $this->actingAs($this->buktiUser)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => $pesananTunai->nomor_pesanan,
                'foto' => $fileBesar,
            ])
            ->assertSessionHasErrors('foto');

        $this->assertSame(0, BuktiTransfer::count());
    }

    public function test_ac15_br08_hanya_satu_sesi_kas_terbuka(): void
    {
        $this->actingAs($this->kasir)
            ->post(route('kas.buka'), ['modal_awal' => 150000])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('kas.index'));

        $this->assertSame(1, SesiKas::whereNull('waktu_tutup')->count());

        // Coba buka sesi kedua saat masih ada yang terbuka -> ditolak
        $this->actingAs($this->kasir)
            ->post(route('kas.buka'), ['modal_awal' => 200000])
            ->assertSessionHasErrors('sesi_kas');

        $this->assertSame(1, SesiKas::count());

        $this->expectException(ValidationException::class);
        app(CashService::class)->buka(100000, $this->kasir);
    }

    public function test_ac11_br07_tutup_kas_ditolak_jika_ada_transfer_lunas_tanpa_bukti(): void
    {
        Storage::fake('local');

        $cashService = app(CashService::class);
        $orderService = app(OrderService::class);

        $sesi = $cashService->buka(100000, $this->kasir);

        $pesananTransfer = $orderService->buat($this->meja, 'Transfer Tamu', [
            ['menu_item_id' => $this->menu->id, 'jumlah' => 2],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesananTransfer, MetodeBayar::Transfer, $this->kasir);

        // Pesanan tidak memiliki sesi_kas_id; pembayaran masuk ke sesi berdasarkan waktu.
        $this->assertTrue($pesananTransfer->fresh()->dibayar_pada->greaterThanOrEqualTo($sesi->waktu_buka));

        // Halaman kas menampilkan daftar pesanan transfer tanpa bukti
        $this->actingAs($this->kasir)
            ->get(route('kas.index'))
            ->assertOk()
            ->assertSee($pesananTransfer->nomor_pesanan);

        // Tutup kas ditolak karena belum ada bukti transfer
        $this->actingAs($this->kasir)
            ->post(route('kas.tutup', $sesi), ['uang_fisik' => 100000])
            ->assertSessionHasErrors('bukti_transfer');

        $this->assertNull($sesi->fresh()->waktu_tutup);

        // Unggah bukti transfer lalu tutup kas -> berhasil
        $this->actingAs($this->buktiUser)
            ->post(route('bukti.store'), [
                'nomor_pesanan' => $pesananTransfer->nomor_pesanan,
                'foto' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->kasir)
            ->post(route('kas.tutup', $sesi), ['uang_fisik' => 100000])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('kas.index'));

        $sesi->refresh();
        $this->assertNotNull($sesi->waktu_tutup);
        $this->assertSame(0, $sesi->selisih);
    }

    public function test_ac14_perhitungan_saldo_seharusnya_selisih_dan_sesi_tertutup_terkunci(): void
    {
        Storage::fake('local');

        $cashService = app(CashService::class);
        $orderService = app(OrderService::class);

        $sesi = $cashService->buka(200000, $this->kasir);

        // Pembayaran tunai 50.000 (masuk perhitungan laci)
        $pesananTunai = $orderService->buat($this->meja, 'Tunai', [
            ['menu_item_id' => $this->menu->id, 'jumlah' => 2],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesananTunai, MetodeBayar::Tunai, $this->kasir);

        // Pembayaran transfer 25.000 + bukti (tidak masuk saldo tunai laci)
        $pesananTransfer = $orderService->buat($this->meja, 'Transfer', [
            ['menu_item_id' => $this->menu->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesananTransfer, MetodeBayar::Transfer, $this->kasir);
        BuktiTransfer::create([
            'pesanan_id' => $pesananTransfer->id,
            'path_file' => 'bukti-transfer/dummy.jpg',
            'diunggah_oleh' => $this->buktiUser->id,
        ]);

        // Transaksi keuangan pada sesi
        TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Modal,
            'sumber_dana' => SumberDana::LaciKasir,
            'jumlah' => 30000,
            'keterangan' => 'Tambah receh',
            'sesi_kas_id' => $sesi->id,
            'dicatat_oleh' => $this->kasir->id,
            'is_uji' => false,
        ]);
        TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Pengeluaran,
            'sumber_dana' => SumberDana::LaciKasir,
            'jumlah' => 20000,
            'keterangan' => 'Beli es batu',
            'sesi_kas_id' => $sesi->id,
            'dicatat_oleh' => $this->kasir->id,
            'is_uji' => false,
        ]);
        TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Hpp,
            'sumber_dana' => SumberDana::LaciKasir,
            'jumlah' => 10000,
            'keterangan' => 'Susu UHT',
            'sesi_kas_id' => $sesi->id,
            'dicatat_oleh' => $this->kasir->id,
            'is_uji' => false,
        ]);
        TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Prive,
            'sumber_dana' => SumberDana::LaciKasir,
            'jumlah' => 5000,
            'keterangan' => 'Prive',
            'sesi_kas_id' => $sesi->id,
            'dicatat_oleh' => $this->kasir->id,
            'is_uji' => false,
        ]);
        // Void -> harus diabaikan
        TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Pengeluaran,
            'sumber_dana' => SumberDana::LaciKasir,
            'jumlah' => 99000,
            'keterangan' => 'Salah catat',
            'sesi_kas_id' => $sesi->id,
            'dicatat_oleh' => $this->kasir->id,
            'is_uji' => false,
            'dibatalkan_pada' => now(),
            'alasan_void' => 'Salah input',
        ]);
        // Rekening bank -> harus diabaikan
        TransaksiKeuangan::create([
            'jenis' => JenisTransaksiKeuangan::Pengeluaran,
            'sumber_dana' => SumberDana::RekeningBank,
            'jumlah' => 77000,
            'keterangan' => 'Bayar listrik via bank',
            'sesi_kas_id' => $sesi->id,
            'dicatat_oleh' => $this->kasir->id,
            'is_uji' => false,
        ]);

        // 200.000 + 50.000 + 30.000 - (20.000 + 10.000 + 5.000) = 245.000
        $this->assertSame(245000, $cashService->saldoSeharusnya($sesi));

        $ditutup = $cashService->tutup($sesi, 240000, $this->kasir);
        $this->assertSame(240000, $ditutup->uang_fisik);
        $this->assertSame(-5000, $ditutup->selisih);
        $this->assertNotNull($ditutup->waktu_tutup);

        // Sesi sudah tutup tidak dapat ditutup/diubah lagi (BR-08)
        $this->expectException(ValidationException::class);
        $cashService->tutup($ditutup, 245000, $this->kasir);
    }
}
