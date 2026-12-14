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
use App\Models\Tiket;
use App\Services\LogService;
use App\Services\OrderService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class LogDanTroubleshootingTest extends TestCase
{
    use RefreshDatabase;

    private Meja $meja;

    private MenuItem $kopi;

    private Pengguna $owner;

    private Pengguna $kasir;

    private Pengguna $barista;

    private Pengguna $pramusaji;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);
        Pengaturan::create(['kunci' => 'ambang_pesanan_nyangkut', 'nilai' => '15']);

        $kategori = KategoriMenu::create(['nama' => 'Minuman', 'urutan' => 1]);
        $this->kopi = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Teras',
            'harga' => 20000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '5', 'kode_qr' => 'QR-MEJA-05']);

        $this->owner = Pengguna::create([
            'nama' => 'Owner Log',
            'username' => 'owner_log',
            'role' => Role::Owner,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Log',
            'username' => 'kasir_log',
            'role' => Role::Kasir,
            'pin' => '2345',
            'aktif' => true,
        ]);

        $this->barista = Pengguna::create([
            'nama' => 'Barista Log',
            'username' => 'barista_log',
            'role' => Role::Barista,
            'pin' => '3456',
            'aktif' => true,
        ]);

        $this->pramusaji = Pengguna::create([
            'nama' => 'Pramusaji Log',
            'username' => 'pramusaji_log',
            'role' => Role::Pramusaji,
            'pin' => '4567',
            'aktif' => true,
        ]);
    }

    public function test_ac35_filter_log_dan_timeline_pesanan_dengan_pelaku_dan_waktu_wib(): void
    {
        $orderService = app(OrderService::class);
        $ticketService = app(TicketService::class);

        $pesanan = $orderService->buat($this->meja, 'Pelanggan Timeline', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Qr);

        $orderService->catatPembayaran($pesanan, MetodeBayar::Transfer, $this->kasir);
        /** @var Tiket $tiket */
        $tiket = $pesanan->tiket()->firstOrFail();

        $tiket = $ticketService->ubahStatus($tiket, StatusTiket::Diterima, $this->barista);
        $tiket = $ticketService->ubahStatus($tiket, StatusTiket::Diproses, $this->barista);
        $tiket = $ticketService->ubahStatus($tiket, StatusTiket::Siap, $this->barista);
        $ticketService->tandaiDiantar($tiket, $this->pramusaji);

        // Non-owner ditolak buka /owner/log
        $this->actingAs($this->kasir)
            ->get(route('log.index'))
            ->assertForbidden();

        // Filter berdasarkan nomor pesanan, pelaku, aksi, rentang tanggal
        $hariIni = now()->timezone('Asia/Jakarta')->toDateString();

        $this->actingAs($this->owner)
            ->get(route('log.index', [
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'pelaku' => 'Kasir Log',
                'aksi' => 'terima_pembayaran',
                'tanggal_mulai' => $hariIni,
                'tanggal_selesai' => $hariIni,
            ]))
            ->assertOk()
            ->assertSee('terima_pembayaran')
            ->assertSee('Kasir Log')
            ->assertSee('WIB');

        // Timeline per pesanan menampilkan seluruh rentetan kejadian + pelaku + WIB
        $this->actingAs($this->owner)
            ->get(route('log.timeline', $pesanan))
            ->assertOk()
            ->assertSee('buat_pesanan')
            ->assertSee('terima_pembayaran')
            ->assertSee('ubah_status_tiket')
            ->assertSee('selesai_pesanan')
            ->assertSee('Kasir Log')
            ->assertSee('WIB');
    }

    public function test_troubleshooting_pesanan_nyangkut_dan_void_oleh_owner(): void
    {
        $orderService = app(OrderService::class);
        $ticketService = app(TicketService::class);

        $pesananNyangkut = $orderService->buat($this->meja, 'Nyangkut', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesananNyangkut, MetodeBayar::Tunai, $this->kasir);

        // Mundurkan waktu_baru agar melewati ambang 15 menit
        $pesananNyangkut->tiket()->update([
            'waktu_baru' => now()->subMinutes(20),
        ]);

        $pesananBaru = $orderService->buat($this->meja, 'Masih Aman', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);
        $orderService->catatPembayaran($pesananBaru, MetodeBayar::Tunai, $this->kasir);

        $this->actingAs($this->owner)
            ->get(route('log.index'))
            ->assertOk()
            ->assertSee($pesananNyangkut->nomor_pesanan)
            ->assertSee('Telegram:')
            ->assertViewHas('pesananNyangkut', fn ($list): bool => $list->contains('id', $pesananNyangkut->id)
                && ! $list->contains('id', $pesananBaru->id));

        // Void tanpa alasan -> ditolak
        $this->actingAs($this->owner)
            ->post(route('log.void', $pesananNyangkut), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        // Void dengan alasan wajib -> dibatalkan & tercatat kembalikan_stok = true (tiket masih baru)
        $this->actingAs($this->owner)
            ->post(route('log.void', $pesananNyangkut), ['alasan' => 'Dapur tutup mendadak'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('log.index'));

        $this->assertSame(StatusPesanan::Dibatalkan, $pesananNyangkut->fresh()->status);
        $this->assertSame('Dapur tutup mendadak', $pesananNyangkut->fresh()->alasan_batal);

        $logBatal = LogAktivitas::query()
            ->where('aksi', 'batal_pesanan')
            ->where('entitas_id', $pesananNyangkut->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue((bool) ($logBatal->detail['kembalikan_stok'] ?? false));

        // Jika tiket sudah diterima, void mencatat kembalikan_stok = false
        /** @var Tiket $tiketBaru */
        $tiketBaru = $pesananBaru->tiket()->firstOrFail();
        $ticketService->ubahStatus($tiketBaru, StatusTiket::Diterima, $this->barista);
        $orderService->batal($pesananBaru, 'Tamu pulang', $this->owner);

        $logBatal2 = LogAktivitas::query()
            ->where('aksi', 'batal_pesanan')
            ->where('entitas_id', $pesananBaru->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertFalse((bool) ($logBatal2->detail['kembalikan_stok'] ?? true));

        // Owner ubah ambang nyangkut
        $this->actingAs($this->owner)
            ->put(route('log.ambang'), ['ambang_pesanan_nyangkut' => 25])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('log.index'));

        $this->assertSame('25', Pengaturan::where('kunci', 'ambang_pesanan_nyangkut')->value('nilai'));
    }

    public function test_ac36_log_tidak_bisa_diubah_atau_dihapus_lewat_http_maupun_model(): void
    {
        $log = LogService::catat('uji_immutabilitas', 'sistem', 1, ['info' => 'asli'], $this->owner);

        $putResp = $this->actingAs($this->owner)->put("/owner/log/{$log->id}", ['aksi' => 'palsu']);
        $patchResp = $this->actingAs($this->owner)->patch("/owner/log/{$log->id}", ['aksi' => 'palsu']);
        $deleteResp = $this->actingAs($this->owner)->delete("/owner/log/{$log->id}");

        $this->assertTrue(in_array($putResp->getStatusCode(), [404, 405], true));
        $this->assertTrue(in_array($patchResp->getStatusCode(), [404, 405], true));
        $this->assertTrue(in_array($deleteResp->getStatusCode(), [404, 405], true));

        $this->actingAs($this->owner)->put('/owner/log', ['aksi' => 'palsu'])->assertStatus(405);
        $this->actingAs($this->owner)->delete('/owner/log')->assertStatus(405);

        $this->assertDatabaseHas('log_aktivitas', [
            'id' => $log->id,
            'aksi' => 'uji_immutabilitas',
        ]);

        // Model menolak save() pada record existing
        try {
            $log->aksi = 'diubah_langsung';
            $log->save();
            $this->fail('Seharusnya save() pada LogAktivitas existing ditolak.');
        } catch (LogicException) {
            $this->assertSame('uji_immutabilitas', $log->fresh()->aksi);
        }

        // Model menolak update() dan delete()
        try {
            $log->update(['aksi' => 'diubah_update']);
            $this->fail('Seharusnya update() ditolak.');
        } catch (LogicException) {
            $this->assertSame('uji_immutabilitas', $log->fresh()->aksi);
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
