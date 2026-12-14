<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\KategoriMenu;
use App\Models\LogAktivitas;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Services\OrderService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DapurDanPramusajiTest extends TestCase
{
    use RefreshDatabase;

    private Meja $meja;

    private MenuItem $kopi;

    private MenuItem $nasi;

    private Pengguna $barista;

    private Pengguna $kitchen;

    private Pengguna $pramusaji;

    private Pengguna $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);
        Pengaturan::create(['kunci' => 'ambang_timer_kuning', 'nilai' => '5']);
        Pengaturan::create(['kunci' => 'ambang_timer_merah', 'nilai' => '10']);

        $kategori = KategoriMenu::create(['nama' => 'Menu Utama', 'urutan' => 1]);

        $this->kopi = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Susu',
            'harga' => 20000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->nasi = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Nasi Goreng',
            'harga' => 30000,
            'stasiun' => Stasiun::Kitchen,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '2', 'kode_qr' => 'QR-MEJA-02']);

        $this->barista = Pengguna::create([
            'nama' => 'Barista Satu',
            'username' => 'barista_kds',
            'role' => Role::Barista,
            'pin' => '1111',
            'aktif' => true,
        ]);

        $this->kitchen = Pengguna::create([
            'nama' => 'Kitchen Satu',
            'username' => 'kitchen_kds',
            'role' => Role::Kitchen,
            'pin' => '2222',
            'aktif' => true,
        ]);

        $this->pramusaji = Pengguna::create([
            'nama' => 'Pramusaji Satu',
            'username' => 'pramusaji_kds',
            'role' => Role::Pramusaji,
            'pin' => '3333',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Satu',
            'username' => 'kasir_kds',
            'role' => Role::Kasir,
            'pin' => '4444',
            'aktif' => true,
        ]);
    }

    private function buatPesananDuaStasiun(): Pesanan
    {
        return app(OrderService::class)->buat(
            meja: $this->meja,
            namaPemesan: 'Tamu Teras',
            items: [
                ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
                ['menu_item_id' => $this->nasi->id, 'jumlah' => 1],
            ],
            sumber: SumberPesanan::Kasir,
            aktor: $this->kasir,
        );
    }

    public function test_ac16_transisi_berurutan_br05_dan_tolak_lompat_atau_mundur(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        /** @var Tiket $tiketBarista */
        $tiketBarista = $pesanan->tiket->firstWhere('stasiun', Stasiun::Barista);
        $ticketService = app(TicketService::class);

        // Tolak lompat baru -> diproses
        try {
            $ticketService->ubahStatus($tiketBarista, StatusTiket::Diproses, $this->barista);
            $this->fail('Seharusnya menolak lompat status.');
        } catch (ValidationException) {
            $this->assertSame(StatusTiket::Baru, $tiketBarista->fresh()->status);
        }

        // Berurutan: baru -> diterima -> diproses -> siap
        $t1 = $ticketService->ubahStatus($tiketBarista, StatusTiket::Diterima, $this->barista);
        $this->assertSame(StatusTiket::Diterima, $t1->status);
        $this->assertNotNull($t1->waktu_diterima);

        $t2 = $ticketService->ubahStatus($t1, StatusTiket::Diproses, $this->barista);
        $this->assertSame(StatusTiket::Diproses, $t2->status);
        $this->assertNotNull($t2->waktu_diproses);

        // Tolak mundur diproses -> diterima
        try {
            $ticketService->ubahStatus($t2, StatusTiket::Diterima, $this->barista);
            $this->fail('Seharusnya menolak mundur status.');
        } catch (ValidationException) {
            $this->assertSame(StatusTiket::Diproses, $t2->fresh()->status);
        }

        $t3 = $ticketService->ubahStatus($t2, StatusTiket::Siap, $this->barista);
        $this->assertSame(StatusTiket::Siap, $t3->status);
        $this->assertNotNull($t3->waktu_siap);
    }

    public function test_ac17_policy_tiket_dan_filter_stasiun_layar_dapur(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        /** @var Tiket $tiketBarista */
        $tiketBarista = $pesanan->tiket->firstWhere('stasiun', Stasiun::Barista);
        /** @var Tiket $tiketKitchen */
        $tiketKitchen = $pesanan->tiket->firstWhere('stasiun', Stasiun::Kitchen);

        // Layar Barista hanya melihat tiket Barista
        $this->actingAs($this->barista)
            ->getJson(route('dapur.tiket'))
            ->assertOk()
            ->assertJsonPath('stasiun', 'barista')
            ->assertJsonCount(1, 'tiket')
            ->assertJsonPath('tiket.0.id', $tiketBarista->id);

        // Layar Kitchen hanya melihat tiket Kitchen
        $this->actingAs($this->kitchen)
            ->getJson(route('dapur.tiket'))
            ->assertOk()
            ->assertJsonPath('stasiun', 'kitchen')
            ->assertJsonCount(1, 'tiket')
            ->assertJsonPath('tiket.0.id', $tiketKitchen->id);

        // Barista mencoba ubah tiket Kitchen -> 403 & tercatat
        $this->actingAs($this->barista)
            ->postJson(route('dapur.tiket.status', $tiketKitchen), ['status' => StatusTiket::Diterima->value])
            ->assertForbidden();

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'akses_ditolak',
            'pengguna_id' => $this->barista->id,
        ]);

        // Barista boleh ubah tiket Barista
        $this->actingAs($this->barista)
            ->postJson(route('dapur.tiket.status', $tiketBarista), ['status' => StatusTiket::Diterima->value])
            ->assertOk()
            ->assertJsonPath('status', 'diterima');
    }

    public function test_ac18_timer_ambang_kuning_merah_br14_suara_dan_tab_masukan(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        /** @var Tiket $tiketBarista */
        $tiketBarista = $pesanan->tiket->firstWhere('stasiun', Stasiun::Barista);

        $this->actingAs($this->barista)
            ->get(route('dapur.index'))
            ->assertOk()
            ->assertSee('Aktifkan suara')
            ->assertSee('Masukan')
            ->assertSee('Barista (Lt. 2)');

        // < 5 menit -> normal
        $tiketBarista->update(['waktu_baru' => now()->subMinutes(2)]);
        $this->actingAs($this->barista)
            ->getJson(route('dapur.tiket'))
            ->assertJsonPath('tiket.0.warna_timer', 'normal');

        // >= 5 menit dan < 10 menit -> kuning
        $tiketBarista->update(['waktu_baru' => now()->subMinutes(6)]);
        $this->actingAs($this->barista)
            ->getJson(route('dapur.tiket'))
            ->assertJsonPath('tiket.0.warna_timer', 'kuning');

        // >= 10 menit -> merah
        $tiketBarista->update(['waktu_baru' => now()->subMinutes(12)]);
        $this->actingAs($this->barista)
            ->getJson(route('dapur.tiket'))
            ->assertJsonPath('tiket.0.warna_timer', 'merah');
    }

    public function test_ac19_antrean_pramusaji_hanya_tiket_siap_br06_dan_tandai_diantar(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        /** @var Tiket $tiketBarista */
        $tiketBarista = $pesanan->tiket->firstWhere('stasiun', Stasiun::Barista);
        $ticketService = app(TicketService::class);

        // Awalnya belum ada tiket siap -> antrean Pramusaji kosong
        $this->actingAs($this->pramusaji)
            ->get(route('antar.index'))
            ->assertOk()
            ->assertSee('Aktifkan suara');

        $this->actingAs($this->pramusaji)
            ->getJson(route('antar.tiket'))
            ->assertOk()
            ->assertJsonCount(0, 'tiket');

        // Barista selesaikan tiket sampai siap
        $t = $ticketService->ubahStatus($tiketBarista, StatusTiket::Diterima, $this->barista);
        $t = $ticketService->ubahStatus($t, StatusTiket::Diproses, $this->barista);
        $ticketService->ubahStatus($t, StatusTiket::Siap, $this->barista);

        // Hanya tiket Barista (siap) yang tampil di antrean Pramusaji, bukan tiket Kitchen (baru)
        $this->actingAs($this->pramusaji)
            ->getJson(route('antar.tiket'))
            ->assertOk()
            ->assertJsonCount(1, 'tiket')
            ->assertJsonPath('tiket.0.id', $tiketBarista->id);

        // Non-pramusaji ditolak menandai diantar
        $this->actingAs($this->barista)
            ->postJson(route('antar.tiket.diantar', $tiketBarista))
            ->assertForbidden();

        // Pramusaji tandai diantar -> status diantar + waktu_diantar terisi
        $this->actingAs($this->pramusaji)
            ->postJson(route('antar.tiket.diantar', $tiketBarista))
            ->assertOk()
            ->assertJsonPath('status', 'diantar');

        $tiketBarista->refresh();
        $this->assertSame(StatusTiket::Diantar, $tiketBarista->status);
        $this->assertNotNull($tiketBarista->waktu_diantar);
    }

    public function test_ac20_observer_tiket_dan_cek_selesai_pesanan(): void
    {
        $ticketService = app(TicketService::class);
        $orderService = app(OrderService::class);

        // Skenario A: Semua tiket diantar dulu, baru pembayaran dicatat
        $pesananA = $this->buatPesananDuaStasiun();
        foreach ($pesananA->tiket as $tiket) {
            $t = $ticketService->ubahStatus($tiket, StatusTiket::Diterima);
            $t = $ticketService->ubahStatus($t, StatusTiket::Diproses);
            $t = $ticketService->ubahStatus($t, StatusTiket::Siap);
            $ticketService->tandaiDiantar($t, $this->pramusaji);
        }

        // Belum lunas -> tetap dikonfirmasi
        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesananA->fresh()->status);

        // Catat bayar lunas -> otomatis selesai
        $orderService->catatPembayaran($pesananA, MetodeBayar::Tunai, $this->kasir);
        $this->assertSame(StatusPesanan::Selesai, $pesananA->fresh()->status);

        // Skenario B: Lunas dulu, tiket terakhir diantar baru menjadi selesai
        $pesananB = $this->buatPesananDuaStasiun();
        $orderService->catatPembayaran($pesananB, MetodeBayar::Transfer, $this->kasir);
        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesananB->fresh()->status);

        /** @var Tiket $tiketBaristaB */
        $tiketBaristaB = $pesananB->tiket->firstWhere('stasiun', Stasiun::Barista);
        /** @var Tiket $tiketKitchenB */
        $tiketKitchenB = $pesananB->tiket->firstWhere('stasiun', Stasiun::Kitchen);

        foreach ([$tiketBaristaB, $tiketKitchenB] as $idx => $tiket) {
            $t = $ticketService->ubahStatus($tiket, StatusTiket::Diterima);
            $t = $ticketService->ubahStatus($t, StatusTiket::Diproses);
            $t = $ticketService->ubahStatus($t, StatusTiket::Siap);
            $ticketService->tandaiDiantar($t, $this->pramusaji);

            if ($idx === 0) {
                $this->assertSame(StatusPesanan::Dikonfirmasi, $pesananB->fresh()->status);
            }
        }

        $this->assertSame(StatusPesanan::Selesai, $pesananB->fresh()->status);

        // Pastikan TiketObserver mencatat perubahan status tiket ke log_aktivitas
        $logTiket = LogAktivitas::query()
            ->where('aksi', 'ubah_status_tiket')
            ->where('entitas', 'tiket')
            ->where('entitas_id', $tiketBaristaB->id)
            ->get();

        $this->assertCount(4, $logTiket);
    }
}
