<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\VarianMenu;
use App\Services\OrderService;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PesananDanMenuTest extends TestCase
{
    use RefreshDatabase;

    private KategoriMenu $kategori;

    private MenuItem $kopi;

    private VarianMenu $varianLarge;

    private MenuItem $nasiGoreng;

    private MenuItem $menuHabis;

    private Meja $meja;

    private Pengguna $kasir;

    private Pengguna $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'jam_buka', 'nilai' => '08:00']);
        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);

        $this->kategori = KategoriMenu::create(['nama' => 'Minuman & Makanan', 'urutan' => 1]);

        $this->kopi = MenuItem::create([
            'kategori_id' => $this->kategori->id,
            'nama' => 'Es Kopi Susu',
            'harga' => 20000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->varianLarge = VarianMenu::create([
            'menu_item_id' => $this->kopi->id,
            'nama' => 'Large',
            'tambahan_harga' => 5000,
        ]);

        $this->nasiGoreng = MenuItem::create([
            'kategori_id' => $this->kategori->id,
            'nama' => 'Nasi Goreng Teras',
            'harga' => 30000,
            'stasiun' => Stasiun::Kitchen,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->menuHabis = MenuItem::create([
            'kategori_id' => $this->kategori->id,
            'nama' => 'Matcha Latte',
            'harga' => 25000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => true,
            'aktif' => true,
        ]);

        $this->meja = Meja::create([
            'nomor' => '1',
            'kode_qr' => 'QR-MEJA-01',
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Uji',
            'username' => 'kasir_uji',
            'role' => Role::Kasir,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->owner = Pengguna::create([
            'nama' => 'Owner Uji',
            'username' => 'owner_uji',
            'role' => Role::Owner,
            'pin' => '5678',
            'aktif' => true,
        ]);
    }

    public function test_ac01_pelanggan_scan_qr_meja_tampil_menu_mobile_first_tanpa_login(): void
    {
        $this->assertGuest();

        $this->get('/?meja=QR-MEJA-01')
            ->assertOk()
            ->assertSee('Meja 1')
            ->assertSee('08:00')
            ->assertSee('Minuman &amp; Makanan', false)
            ->assertSee('Es Kopi Susu')
            ->assertSee('Large')
            ->assertSee('Nasi Goreng Teras')
            ->assertSee('Kirim Pesanan');
    }

    public function test_ac02_halaman_publik_meja_tidak_dikenal_dan_tampilan_menu_sold_out(): void
    {
        $this->get('/?meja=TIDAK-ADA')
            ->assertOk()
            ->assertSee('Meja tidak dikenal')
            ->assertDontSee('form-pesanan-qr');

        $this->get('/?meja=QR-MEJA-01')
            ->assertOk()
            ->assertSee('Meja 1')
            ->assertSee('08:00')
            ->assertSee('Es Kopi Susu')
            ->assertSee('Large')
            ->assertSee('Matcha Latte')
            ->assertSee('Habis')
            ->assertSee('form-pesanan-qr');
    }

    public function test_ac03_br01_pesanan_wajib_minimal_satu_item_dan_nama_pemesan(): void
    {
        $this->post(route('publik.pesanan.store'), [
            'meja_id' => $this->meja->id,
            'nama_pemesan' => '',
            'items' => [],
        ])->assertSessionHasErrors(['nama_pemesan', 'items']);

        $service = app(OrderService::class);

        $this->expectException(ValidationException::class);
        $service->buat($this->meja, '   ', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Qr);
    }

    public function test_ac04_br02_menolak_item_sold_out_saat_dikirim(): void
    {
        $this->post(route('publik.pesanan.store'), [
            'meja_id' => $this->meja->id,
            'nama_pemesan' => 'Andi',
            'items' => [
                [
                    'menu_item_id' => $this->menuHabis->id,
                    'jumlah' => 1,
                ],
            ],
        ])->assertSessionHasErrors(['items.0.menu_item_id']);

        $this->assertSame(0, Pesanan::count());
    }

    public function test_ac05_order_service_buat_nomor_berurutan_bekukan_harga_dan_status_sesuai_sumber(): void
    {
        $service = app(OrderService::class);

        $pesananQr = $service->buat(
            meja: $this->meja,
            namaPemesan: 'Siti',
            items: [
                [
                    'menu_item_id' => $this->kopi->id,
                    'varian_id' => $this->varianLarge->id,
                    'jumlah' => 2,
                    'catatan' => 'Less sugar',
                ],
            ],
            sumber: SumberPesanan::Qr,
        );

        $this->assertSame('ORD-0101', $pesananQr->nomor_pesanan);
        $this->assertSame(StatusPesanan::MenungguKonfirmasi, $pesananQr->status);
        $this->assertNull($pesananQr->dibuat_oleh);
        $this->assertSame(50000, $pesananQr->total);
        $this->assertSame('Es Kopi Susu', $pesananQr->itemPesanan->first()->nama_item);
        $this->assertSame('Large', $pesananQr->itemPesanan->first()->nama_varian);
        $this->assertSame(25000, $pesananQr->itemPesanan->first()->harga_satuan);

        $pesananKasir = $service->buat(
            meja: $this->meja,
            namaPemesan: 'Budi',
            items: [
                ['menu_item_id' => $this->nasiGoreng->id, 'jumlah' => 1],
            ],
            sumber: SumberPesanan::Kasir,
            aktor: $this->kasir,
        );

        $this->assertSame('ORD-0102', $pesananKasir->nomor_pesanan);
        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesananKasir->status);
        $this->assertSame($this->kasir->id, $pesananKasir->dibuat_oleh);
        $this->assertCount(1, $pesananKasir->tiket);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'buat_pesanan',
            'entitas' => 'pesanan',
            'entitas_id' => $pesananQr->id,
        ]);
    }

    public function test_ac06_konfirmasi_pesanan_membuat_tiket_per_stasiun_dan_isi_tiket_id(): void
    {
        $service = app(OrderService::class);

        $pesanan = $service->buat(
            meja: $this->meja,
            namaPemesan: 'Rina',
            items: [
                ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
                ['menu_item_id' => $this->nasiGoreng->id, 'jumlah' => 2],
            ],
            sumber: SumberPesanan::Qr,
        );

        $dikonfirmasi = $service->konfirmasi($pesanan, $this->kasir);

        $this->assertSame(StatusPesanan::Dikonfirmasi, $dikonfirmasi->status);
        $this->assertCount(2, $dikonfirmasi->tiket);

        $tiketBarista = $dikonfirmasi->tiket->firstWhere('stasiun', Stasiun::Barista);
        $tiketKitchen = $dikonfirmasi->tiket->firstWhere('stasiun', Stasiun::Kitchen);

        $this->assertNotNull($tiketBarista);
        $this->assertNotNull($tiketKitchen);
        $this->assertSame(StatusTiket::Baru, $tiketBarista->status);
        $this->assertNotNull($tiketBarista->waktu_baru);

        foreach ($dikonfirmasi->itemPesanan as $item) {
            $this->assertNotNull($item->tiket_id);
        }

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'konfirmasi_pesanan',
            'entitas' => 'pesanan',
            'entitas_id' => $pesanan->id,
        ]);
    }

    public function test_ac07_br03_pelanggan_hanya_bisa_ubah_batal_dalam_1_menit_sebelum_tiket_diterima(): void
    {
        $this->post(route('publik.pesanan.store'), [
            'meja_id' => $this->meja->id,
            'nama_pemesan' => 'Dewi',
            'items' => [
                ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
            ],
        ])->assertRedirect();

        $pesanan = Pesanan::firstOrFail();

        // Dalam 1 menit dan belum ada tiket diterima -> pelanggan bisa ubah
        $this->put(route('publik.pesanan.update', $pesanan), [
            'nama_pemesan' => 'Dewi Ubah',
            'items' => [
                ['menu_item_id' => $this->kopi->id, 'jumlah' => 2],
            ],
        ])->assertRedirect(route('publik.pesanan.show', $pesanan));

        $this->assertSame(40000, $pesanan->fresh()->total);

        // Lewat 1 menit -> pelanggan ditolak (403)
        $this->travel(65)->seconds();

        $this->post(route('publik.pesanan.batal', $pesanan))
            ->assertForbidden();

        // Kasir tetap bisa membatalkan dengan alasan wajib
        $this->actingAs($this->kasir)
            ->post(route('pos.pesanan.batal', $pesanan), [
                'alasan' => '',
            ])
            ->assertSessionHasErrors('alasan');

        $this->actingAs($this->kasir)
            ->post(route('pos.pesanan.batal', $pesanan), [
                'alasan' => 'Pelanggan minta batal di kasir',
            ])
            ->assertRedirect(route('pos.index'));

        $this->assertSame(StatusPesanan::Dibatalkan, $pesanan->fresh()->status);
        $this->assertSame('Pelanggan minta batal di kasir', $pesanan->fresh()->alasan_batal);
    }

    public function test_ac07_pelanggan_ditolak_jika_tiket_sudah_diterima_meski_kurang_dari_1_menit(): void
    {
        $this->post(route('publik.pesanan.store'), [
            'meja_id' => $this->meja->id,
            'nama_pemesan' => 'Fajar',
            'items' => [
                ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
            ],
        ])->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        app(OrderService::class)->konfirmasi($pesanan, $this->kasir);
        $pesanan->tiket()->update(['status' => StatusTiket::Diterima->value, 'waktu_diterima' => now()]);

        $this->post(route('publik.pesanan.batal', $pesanan))
            ->assertForbidden();
    }

    public function test_ac08_kasir_pos_konfirmasi_dan_catat_pembayaran_tunai_atau_transfer(): void
    {
        $service = app(OrderService::class);
        $pesananQr = $service->buat($this->meja, 'Hendra', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 1],
        ], SumberPesanan::Qr);

        $this->actingAs($this->kasir)
            ->post(route('pos.pesanan.konfirmasi', $pesananQr))
            ->assertRedirect(route('pos.index'));

        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesananQr->fresh()->status);

        $this->actingAs($this->kasir)
            ->post(route('pos.pesanan.bayar', $pesananQr), [
                'metode_bayar' => MetodeBayar::Transfer->value,
            ])
            ->assertRedirect(route('pos.index'));

        $pesananQr->refresh();
        $this->assertSame(StatusBayar::Lunas, $pesananQr->status_bayar);
        $this->assertSame(MetodeBayar::Transfer, $pesananQr->metode_bayar);

        // Buat pesanan langsung dari POS Kasir dengan pembayaran tunai
        $this->actingAs($this->kasir)
            ->post(route('pos.store'), [
                'meja_id' => $this->meja->id,
                'nama_pemesan' => 'Walk In',
                'metode_bayar' => MetodeBayar::Tunai->value,
                'items' => [
                    ['menu_item_id' => $this->nasiGoreng->id, 'jumlah' => 1],
                ],
            ])
            ->assertRedirect(route('pos.index'));

        $walkIn = Pesanan::where('nama_pemesan', 'Walk In')->firstOrFail();
        $this->assertSame(StatusPesanan::Dikonfirmasi, $walkIn->status);
        $this->assertSame(StatusBayar::Lunas, $walkIn->status_bayar);
        $this->assertSame(MetodeBayar::Tunai, $walkIn->metode_bayar);
    }

    public function test_ac13_perubahan_sold_out_oleh_kasir_tampil_di_halaman_pelanggan(): void
    {
        $this->get('/?meja=QR-MEJA-01')
            ->assertOk()
            ->assertSee('Nasi Goreng Teras');

        $this->actingAs($this->kasir)
            ->patch(route('pos.menu.sold-out', $this->nasiGoreng))
            ->assertRedirect(route('pos.index'));

        $this->assertTrue($this->nasiGoreng->fresh()->sold_out);

        // Pada pemuatan berikutnya, item tampil Habis di halaman pelanggan
        $response = $this->get('/?meja=QR-MEJA-01');
        $response->assertOk();
        $this->assertStringContainsString('Habis', $response->getContent());
    }

    public function test_ac23_harga_baru_tidak_mengubah_pesanan_lama(): void
    {
        $pesanan = app(OrderService::class)->buat($this->meja, 'Lama', [
            ['menu_item_id' => $this->kopi->id, 'varian_id' => $this->varianLarge->id, 'jumlah' => 2],
        ], SumberPesanan::Qr);

        $this->assertSame(25000, $pesanan->itemPesanan->first()->harga_satuan);
        $this->assertSame(50000, $pesanan->total);

        $this->actingAs($this->owner)
            ->put(route('menu.item.update', $this->kopi), [
                'kategori_id' => $this->kategori->id,
                'nama' => 'Es Kopi Susu Spesial',
                'harga' => 35000,
                'stasiun' => Stasiun::Barista->value,
                'aktif' => '1',
                'sold_out' => '0',
            ])
            ->assertRedirect(route('menu.index'));

        $this->assertSame(35000, $this->kopi->fresh()->harga);

        $pesanan->refresh();
        $this->assertSame('Es Kopi Susu', $pesanan->itemPesanan->first()->nama_item);
        $this->assertSame(25000, $pesanan->itemPesanan->first()->harga_satuan);
        $this->assertSame(50000, $pesanan->total);
    }

    public function test_tugas3_qr_meja_valid_dan_tidak_dikenal(): void
    {
        $this->get('/?meja=QR-MEJA-01')
            ->assertOk()
            ->assertSee('Meja 1')
            ->assertSee('form-pesanan-qr');

        $this->get('/?meja=BUDU-ADA')
            ->assertOk()
            ->assertSee('Meja tidak dikenal')
            ->assertDontSee('form-pesanan-qr');
    }

    public function test_tugas3_upload_foto_valid_dan_invalid(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner)
            ->post(route('menu.item.store'), [
                'kategori_id' => $this->kopi->kategori_id,
                'nama' => 'Manga Baru',
                'deskripsi' => 'Deskripsi singkat',
                'foto' => UploadedFile::fake()->image('foto.jpg', 600, 600),
                'harga' => 15000,
                'urutan' => 5,
                'stasiun' => 'barista',
                'aktif' => 1,
            ])
            ->assertRedirect(route('menu.index'));

        $item = MenuItem::where('nama', 'Manga Baru')->firstOrFail();
        $this->assertNotNull($item->foto_path);
        $this->assertStringEndsWith('.jpg', $item->foto_path);
        $this->assertTrue(Storage::disk('public')->exists($item->foto_path));
        $this->assertSame(5, $item->urutan);

        $this->actingAs($this->owner)
            ->post(route('menu.item.store'), [
                'kategori_id' => $this->kopi->kategori_id,
                'nama' => 'Foto Invalid',
                'foto' => UploadedFile::fake()->create('foto.txt', 10, 'text/plain'),
                'harga' => 1000,
                'stasiun' => 'barista',
            ])
            ->assertSessionHasErrors('foto');
    }

    public function test_tugas3_regenerate_kode_mejalahi_tidak_berlaku(): void
    {
        $meja = Meja::create(['nomor' => '9', 'kode_qr' => 'LAMA-123']);

        $this->actingAs($this->owner)
            ->post(route('owner.meja.regenerate', $meja))
            ->assertRedirect(route('owner.meja.index'));

        $meja->refresh();
        $this->assertNotSame('LAMA-123', $meja->kode_qr);

        $this->get('/?meja=LAMA-123')
            ->assertOk()
            ->assertSee('Meja tidak dikenal');

        $this->get('/?meja='.$meja->kode_qr)
            ->assertOk()
            ->assertSee('Meja 9');
    }

    public function test_tugas3_non_owner_dapat_403(): void
    {
        $this->actingAs($this->kasir)
            ->get(route('owner.meja.index'))
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->get(route('menu.index'))
            ->assertForbidden();
    }

    public function test_tugas3_qr_service_menghasilkan_svg(): void
    {
        $svg = app(QrService::class)->svg('https://menu.example.id/?meja=QR-MEJA-01');

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertStringContainsString('viewBox', $svg);
    }
}
