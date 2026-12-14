<?php

namespace Tests\Feature;

use App\Enums\GrupTelegram;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusKirimTelegram;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Jobs\KirimNotifikasiTelegramJob;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\NotifikasiTelegram;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Tiket;
use App\Services\OrderService;
use App\Services\TelegramService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $kasir;

    private Pengguna $barista;

    private Meja $meja;

    private MenuItem $kopi;

    private MenuItem $nasi;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);
        Pengaturan::create(['kunci' => 'ambang_timer_merah', 'nilai' => '10']);
        Pengaturan::create(['kunci' => 'ambang_pesanan_nyangkut', 'nilai' => '15']);
        Pengaturan::create(['kunci' => 'token_telegram', 'nilai' => '123456789:SECRETTOKENXYZ']);
        Pengaturan::create(['kunci' => 'telegram_chat_id_barista', 'nilai' => '-1001']);
        Pengaturan::create(['kunci' => 'telegram_chat_id_kitchen', 'nilai' => '-1002']);
        Pengaturan::create(['kunci' => 'telegram_chat_id_pramusaji', 'nilai' => '-1003']);
        Pengaturan::create(['kunci' => 'telegram_chat_id_pengingat', 'nilai' => '-1004']);

        $this->owner = Pengguna::create([
            'nama' => 'Owner Tele',
            'username' => 'owner_tele',
            'role' => Role::Owner,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Tele',
            'username' => 'kasir_tele',
            'role' => Role::Kasir,
            'pin' => '2345',
            'aktif' => true,
        ]);

        $this->barista = Pengguna::create([
            'nama' => 'Barista Tele',
            'username' => 'barista_tele',
            'role' => Role::Barista,
            'pin' => '3456',
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '9', 'kode_qr' => 'QR-MEJA-09']);

        $kategori = KategoriMenu::create(['nama' => 'Menu', 'urutan' => 1]);
        $this->kopi = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Teras',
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
    }

    public function test_ac33_pengaturan_token_tersamar_observer_tiket_dan_scheduler_pengingat(): void
    {
        // Token tidak ditampilkan penuh di halaman pengaturan
        $this->actingAs($this->owner)
            ->get(route('pengaturan.index'))
            ->assertOk()
            ->assertDontSee('123456789:SECRETTOKENXYZ')
            ->assertSee('1234')
            ->assertSee('NXYZ');

        // Simpan pengaturan chat id
        $this->actingAs($this->owner)
            ->put(route('pengaturan.update'), [
                'token_telegram' => '',
                'telegram_chat_id_barista' => '-1001',
                'telegram_chat_id_kitchen' => '-1002',
                'telegram_chat_id_pramusaji' => '-1003',
                'telegram_chat_id_pengingat' => '-1004',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pengaturan.index'));

        $this->assertSame('123456789:SECRETTOKENXYZ', Pengaturan::where('kunci', 'token_telegram')->value('nilai'));

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $orderService = app(OrderService::class);
        $ticketService = app(TicketService::class);

        $pesanan = $orderService->buat($this->meja, 'Tamu Tele', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
            ['menu_item_id' => $this->nasi->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);

        // Tiket dibuat -> kirim ke grup barista (-1001) dan kitchen (-1002)
        Http::assertSent(fn (Request $req): bool => $req['chat_id'] === '-1001');
        Http::assertSent(fn (Request $req): bool => $req['chat_id'] === '-1002');

        /** @var Tiket $tiketBarista */
        $tiketBarista = $pesanan->tiket->firstWhere('stasiun', Stasiun::Barista);
        /** @var Tiket $tiketKitchen */
        $tiketKitchen = $pesanan->tiket->firstWhere('stasiun', Stasiun::Kitchen);

        // Tiket barista siap -> kirim ke grup pramusaji (-1003)
        $t = $ticketService->ubahStatus($tiketBarista, StatusTiket::Diterima, $this->barista);
        $t = $ticketService->ubahStatus($t, StatusTiket::Diproses, $this->barista);
        $ticketService->ubahStatus($t, StatusTiket::Siap, $this->barista);

        Http::assertSent(fn (Request $req): bool => $req['chat_id'] === '-1003');

        // Tiket kitchen masih 'baru' dan lewat ambang 10 menit -> scheduler kirim pengingat (-1004) 1x saja
        $tiketKitchen->update(['waktu_baru' => now()->subMinutes(20)]);

        $this->artisan('teras:pengingat-tiket-telat')->assertSuccessful();
        $this->artisan('teras:pengingat-tiket-telat')->assertSuccessful();

        $pengingatCount = NotifikasiTelegram::query()
            ->where('tiket_id', $tiketKitchen->id)
            ->where('grup', GrupTelegram::Pengingat->value)
            ->count();

        $this->assertSame(1, $pengingatCount);
        Http::assertSent(fn (Request $req): bool => $req['chat_id'] === '-1004');

        // UI-17 menampilkan status kirim Telegram per tiket
        $this->actingAs($this->owner)
            ->get(route('log.index'))
            ->assertOk()
            ->assertSee($pesanan->nomor_pesanan)
            ->assertSee('terkirim');
    }

    public function test_ac34_c05_telegram_gagal_pesanan_tetap_berhasil_kegagalan_tercatat_dan_diulang(): void
    {
        Http::fakeSequence('https://api.telegram.org/*')
            ->push(['ok' => false, 'description' => 'Bad Gateway'], 500)
            ->push(['ok' => true], 200);

        $orderService = app(OrderService::class);

        // Pesanan tetap berhasil dibuat dan dikonfirmasi meski Telegram error 500 (C-05)
        $pesanan = $orderService->buat($this->meja, 'Tamu C05', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);

        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->fresh()->status);
        $this->assertCount(1, $pesanan->tiket);

        $notif = NotifikasiTelegram::query()
            ->where('tiket_id', $pesanan->tiket->first()->id)
            ->firstOrFail();

        $this->assertSame(StatusKirimTelegram::Gagal, $notif->status_kirim);
        $this->assertSame(1, $notif->percobaan);

        $job = new KirimNotifikasiTelegramJob($notif->id);
        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 60], $job->backoff);

        // Saat Telegram pulih dan job diulang -> percobaan bertambah & status menjadi terkirim
        $job->handle(app(TelegramService::class));

        $notif->refresh();
        $this->assertSame(StatusKirimTelegram::Terkirim, $notif->status_kirim);
        $this->assertSame(2, $notif->percobaan);
    }
}
