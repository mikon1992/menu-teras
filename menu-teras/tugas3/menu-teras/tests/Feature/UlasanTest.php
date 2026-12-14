<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\ItemPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Tiket;
use App\Models\Ulasan;
use App\Services\OrderService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UlasanTest extends TestCase
{
    use RefreshDatabase;

    private Meja $meja;

    private MenuItem $kopi;

    private MenuItem $nasi;

    private Pengguna $barista;

    private Pengguna $kitchen;

    private Pengguna $pramusaji;

    private Pengguna $owner;

    private Pengguna $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);

        $kategori = KategoriMenu::create(['nama' => 'Menu', 'urutan' => 1]);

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

        $this->meja = Meja::create(['nomor' => '4', 'kode_qr' => 'QR-MEJA-04']);

        $this->barista = Pengguna::create([
            'nama' => 'Barista Ulasan',
            'username' => 'barista_ulasan',
            'role' => Role::Barista,
            'pin' => '1111',
            'aktif' => true,
        ]);

        $this->kitchen = Pengguna::create([
            'nama' => 'Kitchen Ulasan',
            'username' => 'kitchen_ulasan',
            'role' => Role::Kitchen,
            'pin' => '2222',
            'aktif' => true,
        ]);

        $this->pramusaji = Pengguna::create([
            'nama' => 'Pramusaji Ulasan',
            'username' => 'pramusaji_ulasan',
            'role' => Role::Pramusaji,
            'pin' => '3333',
            'aktif' => true,
        ]);

        $this->owner = Pengguna::create([
            'nama' => 'Owner Ulasan',
            'username' => 'owner_ulasan',
            'role' => Role::Owner,
            'pin' => '4444',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Ulasan',
            'username' => 'kasir_ulasan',
            'role' => Role::Kasir,
            'pin' => '5555',
            'aktif' => true,
        ]);
    }

    public function test_ac21_halaman_masukan_hanya_item_diantar_br10_dan_filter_tab_masukan_dapur(): void
    {
        // Pesanan tidak valid -> Pesanan tidak ditemukan
        $this->get('/?masukan=ORD-9999')
            ->assertOk()
            ->assertSee('Pesanan tidak ditemukan')
            ->assertDontSee('Kirim Ulasan');

        $orderService = app(OrderService::class);
        $ticketService = app(TicketService::class);

        $pesanan = $orderService->buat($this->meja, 'Tamu Ulasan', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
            ['menu_item_id' => $this->nasi->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);

        /** @var Tiket $tiketBarista */
        $tiketBarista = $pesanan->tiket->firstWhere('stasiun', Stasiun::Barista);
        /** @var Tiket $tiketKitchen */
        $tiketKitchen = $pesanan->tiket->firstWhere('stasiun', Stasiun::Kitchen);

        /** @var ItemPesanan $itemKopi */
        $itemKopi = $pesanan->itemPesanan->firstWhere('menu_item_id', $this->kopi->id);
        /** @var ItemPesanan $itemNasi */
        $itemNasi = $pesanan->itemPesanan->firstWhere('menu_item_id', $this->nasi->id);

        // Hanya Barista yang sudah diantar; Kitchen masih baru
        $t = $ticketService->ubahStatus($tiketBarista, StatusTiket::Diterima, $this->barista);
        $t = $ticketService->ubahStatus($t, StatusTiket::Diproses, $this->barista);
        $t = $ticketService->ubahStatus($t, StatusTiket::Siap, $this->barista);
        $ticketService->tandaiDiantar($t, $this->pramusaji);

        // Halaman masukan hanya menampilkan Kopi Susu (diantar), tidak menampilkan Nasi Goreng (BR-10)
        $this->get('/?masukan='.$pesanan->nomor_pesanan)
            ->assertOk()
            ->assertSee('Kopi Susu')
            ->assertDontSee('Nasi Goreng');

        // Kirim ulasan untuk item belum diantar ditolak
        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $itemNasi->id,
            'rating' => 4,
            'komentar' => 'Belum diantar',
        ])->assertSessionHasErrors('item_pesanan_id');

        // Kirim ulasan untuk item Kopi Susu (diantar) berhasil
        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $itemKopi->id,
            'rating' => 5,
            'komentar' => 'Kopinya mantap',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home', ['masukan' => $pesanan->nomor_pesanan]));

        // Selesaikan tiket Kitchen dan kirim ulasan Nasi Goreng
        $tk = $ticketService->ubahStatus($tiketKitchen, StatusTiket::Diterima, $this->kitchen);
        $tk = $ticketService->ubahStatus($tk, StatusTiket::Diproses, $this->kitchen);
        $tk = $ticketService->ubahStatus($tk, StatusTiket::Siap, $this->kitchen);
        $ticketService->tandaiDiantar($tk, $this->pramusaji);

        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $itemNasi->id,
            'rating' => 4,
            'komentar' => 'Porsinya pas',
        ])->assertSessionHasNoErrors();

        // Tab Masukan di layar dapur:
        // Barista hanya melihat ulasan stasiun barista
        $this->actingAs($this->barista)
            ->getJson(route('dapur.tiket'))
            ->assertOk()
            ->assertJsonCount(1, 'masukan')
            ->assertJsonPath('masukan.0.nama_item', 'Kopi Susu')
            ->assertJsonPath('masukan.0.stasiun', 'barista');

        // Kitchen hanya melihat ulasan stasiun kitchen
        $this->actingAs($this->kitchen)
            ->getJson(route('dapur.tiket'))
            ->assertOk()
            ->assertJsonCount(1, 'masukan')
            ->assertJsonPath('masukan.0.nama_item', 'Nasi Goreng')
            ->assertJsonPath('masukan.0.stasiun', 'kitchen');

        // Owner melihat semua ulasan
        $this->actingAs($this->owner)
            ->getJson(route('dapur.tiket'))
            ->assertOk()
            ->assertJsonCount(2, 'masukan');
    }

    public function test_ac22_validasi_rating_1_sampai_5_dan_tolak_ulasan_duplikat(): void
    {
        $orderService = app(OrderService::class);
        $ticketService = app(TicketService::class);

        $pesanan = $orderService->buat($this->meja, 'Tamu Duplikat', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Kasir, $this->kasir);

        /** @var Tiket $tiket */
        $tiket = $pesanan->tiket->firstOrFail();
        $t = $ticketService->ubahStatus($tiket, StatusTiket::Diterima, $this->barista);
        $t = $ticketService->ubahStatus($t, StatusTiket::Diproses, $this->barista);
        $t = $ticketService->ubahStatus($t, StatusTiket::Siap, $this->barista);
        $ticketService->tandaiDiantar($t, $this->pramusaji);

        /** @var ItemPesanan $item */
        $item = $pesanan->itemPesanan->firstOrFail();

        // Rating di luar 1-5 ditolak
        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $item->id,
            'rating' => 6,
        ])->assertSessionHasErrors('rating');

        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $item->id,
            'rating' => 0,
        ])->assertSessionHasErrors('rating');

        // Pengiriman pertama berhasil
        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $item->id,
            'rating' => 5,
            'komentar' => 'Pertama',
        ])->assertSessionHasNoErrors();

        // Pengiriman kedua untuk item_pesanan yang sama ditolak (AC-22)
        $this->post(route('publik.masukan.store'), [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'item_pesanan_id' => $item->id,
            'rating' => 2,
            'komentar' => 'Kedua',
        ])->assertSessionHasErrors('item_pesanan_id');

        $this->assertSame(1, Ulasan::where('item_pesanan_id', $item->id)->count());
    }
}
