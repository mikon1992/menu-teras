<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Services\CashierService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PesananPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private Meja $meja;

    private MenuItem $minuman;

    private MenuItem $makanan;

    private Pengguna $kasir;

    private Pengguna $kitchen;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::updateOrCreate(['kunci' => 'nomor_pesanan_terakhir'], ['nilai' => '100']);
        Pengaturan::updateOrCreate(['kunci' => 'wajib_bayar_dulu'], ['nilai' => '1']);
        Pengaturan::updateOrCreate(['kunci' => 'batas_menunggu_bayar_menit'], ['nilai' => '15']);

        $kategori = KategoriMenu::create(['nama' => 'Menu Uji', 'urutan' => 1]);
        $this->minuman = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Uji',
            'harga' => 20000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);
        $this->makanan = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Nasi Uji',
            'harga' => 30000,
            'stasiun' => Stasiun::Kitchen,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '1', 'kode_qr' => 'KODE-MEJA-1']);
        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Uji',
            'username' => 'kasir_bayar_uji',
            'role' => Role::Kasir,
            'pin' => '1234',
            'aktif' => true,
        ]);
        $this->kitchen = Pengguna::create([
            'nama' => 'Kitchen Uji',
            'username' => 'kitchen_bayar_uji',
            'role' => Role::Kitchen,
            'pin' => '2345',
            'aktif' => true,
        ]);
    }

    public function test_order_is_held_without_tickets_then_payment_checks_version_amount_and_duplicates(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        $this->assertSame(StatusPesanan::MenungguBayar, $pesanan->status);
        $this->assertSame(StatusBayar::BelumBayar, $pesanan->status_bayar);
        $this->assertCount(0, $pesanan->tiket);

        $cashier = app(CashierService::class);
        $this->assertValidationFails(
            fn () => $cashier->terimaPembayaran($pesanan, MetodeBayar::Tunai, $pesanan->total - 1, 1, $this->kasir),
            'uang_diterima',
        );

        $pesanan = app(OrderService::class)->ubah(
            $pesanan,
            'Nama Baru',
            [
                ['menu_item_id' => $this->minuman->id, 'jumlah' => 1],
                ['menu_item_id' => $this->makanan->id, 'jumlah' => 1],
            ],
        );
        $this->assertValidationFails(
            fn () => $cashier->terimaPembayaran($pesanan, MetodeBayar::Transfer, null, 1, $this->kasir),
            'versi',
        );

        $lunas = $cashier->terimaPembayaran($pesanan, MetodeBayar::Transfer, null, $pesanan->versi, $this->kasir);
        $this->assertSame(StatusBayar::Lunas, $lunas->status_bayar);
        $this->assertCount(2, $lunas->tiket);
        $this->assertSame($lunas->tiket->first()->id, $lunas->itemPesanan->first()->tiket_id);

        $this->assertValidationFails(
            fn () => $cashier->terimaPembayaran($lunas, MetodeBayar::Transfer, null, $lunas->versi, $this->kasir),
            'pesanan',
        );
    }

    public function test_expired_unpaid_order_is_cancelled_with_reason_and_log(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        $this->travel(16)->minutes();

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertExitCode(0);

        $this->assertSame(StatusPesanan::Dibatalkan, $pesanan->fresh()->status);
        $this->assertSame('Kedaluwarsa: belum dibayar', $pesanan->fresh()->alasan_batal);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'pesanan_kedaluwarsa',
            'entitas_id' => $pesanan->id,
        ]);
    }

    public function test_customer_can_edit_or_cancel_before_payment_but_not_after(): void
    {
        $this->post(route('publik.pesanan.store'), [
            'kode_meja' => $this->meja->kode_qr,
            'website' => '',
            'nama_pemesan' => 'Pelanggan',
            'items' => [['menu_item_id' => $this->minuman->id, 'jumlah' => 1]],
        ])->assertRedirect();

        $belumBayar = Pesanan::firstOrFail();
        $this->put(route('publik.pesanan.update', $belumBayar), [
            'nama_pemesan' => 'Pelanggan Ubah',
            'items' => [['menu_item_id' => $this->makanan->id, 'jumlah' => 2]],
        ])->assertRedirect();
        $this->assertSame(2 * $this->makanan->harga, $belumBayar->fresh()->total);

        $sudahDibayar = $this->buatPesananDuaStasiun();
        app(CashierService::class)->terimaPembayaran(
            $sudahDibayar,
            MetodeBayar::Transfer,
            null,
            $sudahDibayar->versi,
            $this->kasir,
        );

        $this->put(route('publik.pesanan.update', $sudahDibayar), [
            'nama_pemesan' => 'Pelanggan Ubah',
            'items' => [['menu_item_id' => $this->minuman->id, 'jumlah' => 1]],
        ])->assertForbidden();
        $this->post(route('publik.pesanan.batal', $sudahDibayar))->assertForbidden();
    }

    public function test_cashier_scan_requires_login_and_short_code_lookup_works(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();

        $this->get(route('pos.scan.token', $pesanan->token_publik))
            ->assertRedirect(route('login'));

        $this->actingAs($this->kasir)
            ->post(route('pos.scan.kode'), ['kode_pendek' => strtolower($pesanan->kode_pendek)])
            ->assertRedirect(route('pos.scan.token', $pesanan->token_publik));

        $this->get(route('publik.pesanan.show', $pesanan->token_publik))
            ->assertOk()
            ->assertSee('data-qr-value')
            ->assertSee(route('pos.scan.token', $pesanan->token_publik));

        $this->get(route('pos.bayar.show', $pesanan->token_publik))->assertOk();

        $this->post(route('pos.pesanan.bayar', $pesanan), [
            'metode_bayar' => MetodeBayar::Qris->value,
            'versi' => $pesanan->versi,
        ])->assertRedirect(route('pos.index'));
        $this->assertSame(StatusBayar::Lunas, $pesanan->fresh()->status_bayar);
    }

    public function test_disabling_pay_first_creates_tickets_and_cancelled_orders_are_hidden_from_kitchen(): void
    {
        Pengaturan::query()->where('kunci', 'wajib_bayar_dulu')->update(['nilai' => '0']);
        $pesanan = $this->buatPesananDuaStasiun();

        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->status);
        $this->assertSame(StatusBayar::BelumBayar, $pesanan->status_bayar);
        $this->assertCount(2, $pesanan->tiket);

        app(OrderService::class)->batal($pesanan);

        $this->actingAs($this->kitchen)
            ->getJson(route('dapur.tiket'))
            ->assertOk()
            ->assertJsonCount(0, 'tiket');
    }

    public function test_honeypot_rejects_submission_and_order_endpoint_throttles_in_indonesian(): void
    {
        $this->post(route('publik.pesanan.store'), [
            'kode_meja' => $this->meja->kode_qr,
            'website' => 'spam.example',
            'nama_pemesan' => 'Pelanggan',
            'items' => [['menu_item_id' => $this->minuman->id, 'jumlah' => 1]],
        ])->assertSessionHasErrors('website');
        $this->assertSame(0, Pesanan::count());

        for ($request = 0; $request < 9; $request++) {
            $this->post(route('publik.pesanan.store'), [])->assertRedirect();
        }

        $this->post(route('publik.pesanan.store'), [])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak perubahan pesanan');
    }

    public function test_maximum_three_unpaid_orders_is_enforced_per_session_and_table(): void
    {
        $payload = [
            'kode_meja' => $this->meja->kode_qr,
            'website' => '',
            'nama_pemesan' => 'Pelanggan',
            'items' => [['menu_item_id' => $this->minuman->id, 'jumlah' => 1]],
        ];

        for ($order = 0; $order < 3; $order++) {
            $this->post(route('publik.pesanan.store'), $payload)->assertRedirect();
        }

        $this->post(route('publik.pesanan.store'), $payload)
            ->assertSessionHasErrors('items');
        $this->assertSame(3, Pesanan::count());
    }

    public function test_public_form_uses_qr_table_code_and_limits_item_rows_to_thirty(): void
    {
        $this->get('/?meja=1')
            ->assertOk()
            ->assertSee('Meja tidak dikenal');

        $this->post(route('publik.pesanan.store'), [
            'kode_meja' => $this->meja->nomor,
            'website' => '',
            'nama_pemesan' => 'Pelanggan',
            'items' => [['menu_item_id' => $this->minuman->id, 'jumlah' => 1]],
        ])->assertSessionHasErrors('kode_meja');

        $items = array_fill(0, 31, ['menu_item_id' => $this->minuman->id, 'jumlah' => 1]);
        $this->post(route('publik.pesanan.store'), [
            'kode_meja' => $this->meja->kode_qr,
            'website' => '',
            'nama_pemesan' => 'Pelanggan',
            'items' => $items,
        ])->assertSessionHasErrors('items');
        $this->assertSame(0, Pesanan::count());
    }

    public function test_public_status_endpoint_is_limited_to_sixty_requests_per_minute(): void
    {
        $pesanan = $this->buatPesananDuaStasiun();
        $this->get('/')->assertOk();
        $url = route('publik.pesanan.status', $pesanan->token_publik);

        for ($request = 0; $request < 60; $request++) {
            $this->get($url)->assertOk();
        }

        $this->get($url)
            ->assertStatus(429)
            ->assertSee('Terlalu sering memeriksa status');
    }

    private function buatPesananDuaStasiun(): Pesanan
    {
        return app(OrderService::class)->buat(
            $this->meja,
            'Pelanggan',
            [
                ['menu_item_id' => $this->minuman->id, 'jumlah' => 1],
                ['menu_item_id' => $this->makanan->id, 'jumlah' => 1],
            ],
            SumberPesanan::Qr,
        );
    }

    private function assertValidationFails(callable $action, string $field): void
    {
        try {
            $action();
            $this->fail("Expected validation failure for {$field}.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }
}
