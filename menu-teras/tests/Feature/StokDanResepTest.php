<?php

namespace Tests\Feature;

use App\Enums\JenisMutasiStok;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Tiket;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokDanResepTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $kasir;

    private Pengguna $barista;

    private Meja $meja;

    private MenuItem $kopi;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create(['kunci' => 'nomor_pesanan_terakhir', 'nilai' => '100']);

        $this->owner = Pengguna::create([
            'nama' => 'Owner Stok',
            'username' => 'owner_stok',
            'role' => Role::Owner,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Stok',
            'username' => 'kasir_stok',
            'role' => Role::Kasir,
            'pin' => '2345',
            'aktif' => true,
        ]);

        $this->barista = Pengguna::create([
            'nama' => 'Barista Stok',
            'username' => 'barista_stok',
            'role' => Role::Barista,
            'pin' => '3456',
            'aktif' => true,
        ]);

        $this->meja = Meja::create(['nomor' => '7', 'kode_qr' => 'QR-MEJA-07']);

        $kategori = KategoriMenu::create(['nama' => 'Kopi', 'urutan' => 1]);
        $this->kopi = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Kopi Susu Gula Aren',
            'harga' => 25000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);
    }

    public function test_ac29_crud_bahan_resep_hpp_mutasi_dan_peringatan_stok_menipis(): void
    {
        $this->actingAs($this->kasir)
            ->get(route('stok.index'))
            ->assertForbidden();

        // Tambah bahan
        $this->actingAs($this->owner)
            ->post(route('stok.bahan.store'), [
                'nama' => 'Espresso Blend',
                'satuan' => 'gram',
                'stok' => 50,
                'stok_minimum' => 100,
                'harga_satuan' => 300,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('stok.index'));

        $this->actingAs($this->owner)
            ->post(route('stok.bahan.store'), [
                'nama' => 'Susu Segar',
                'satuan' => 'ml',
                'stok' => 1000,
                'stok_minimum' => 200,
                'harga_satuan' => 25,
            ])
            ->assertSessionHasNoErrors();

        $biji = Bahan::where('nama', 'Espresso Blend')->firstOrFail();
        $susu = Bahan::where('nama', 'Susu Segar')->firstOrFail();

        // Peringatan stok menipis muncul di halaman stok dan dashboard owner (biji 50 <= 100)
        $this->actingAs($this->owner)
            ->get(route('stok.index'))
            ->assertOk()
            ->assertSee('Peringatan Stok Menipis')
            ->assertSee('Espresso Blend');

        $this->actingAs($this->owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Peringatan Stok Menipis')
            ->assertSee('Espresso Blend');

        // Stok masuk +200 -> 250 dan mutasi masuk tercatat
        $this->actingAs($this->owner)
            ->post(route('stok.bahan.masuk', $biji), ['jumlah' => 200])
            ->assertSessionHasNoErrors();

        $this->assertSame(250.0, (float) $biji->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'bahan_id' => $biji->id,
            'jenis' => JenisMutasiStok::Masuk->value,
        ]);

        // Koreksi manual ke 220 -> mutasi koreksi tercatat (-30)
        $this->actingAs($this->owner)
            ->post(route('stok.bahan.koreksi', $biji), ['stok_baru' => 220])
            ->assertSessionHasNoErrors();

        $this->assertSame(220.0, (float) $biji->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'bahan_id' => $biji->id,
            'jenis' => JenisMutasiStok::Koreksi->value,
        ]);

        // Simpan resep: 18g Espresso Blend (18*300 = 5.400) + 150ml Susu Segar (150*25 = 3.750) = HPP Rp 9.150
        $this->actingAs($this->owner)
            ->post(route('stok.resep.store', $this->kopi), [
                'bahan_id' => $biji->id,
                'jumlah_pakai' => 18,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner)
            ->post(route('stok.resep.store', $this->kopi), [
                'bahan_id' => $susu->id,
                'jumlah_pakai' => 150,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(9150, app(StockService::class)->hitungHppMenu($this->kopi));

        $this->actingAs($this->owner)
            ->get(route('stok.index'))
            ->assertOk()
            ->assertSee('HPP: Rp 9.150');
    }

    public function test_ac30_br09_potong_stok_saat_konfirmasi_dan_kembalikan_saat_batal_sebelum_tiket_diterima(): void
    {
        $biji = Bahan::create([
            'nama' => 'Biji Kopi',
            'satuan' => 'gram',
            'stok' => 100,
            'stok_minimum' => 50,
            'harga_satuan' => 250,
        ]);

        // Resep 20 gram per porsi
        $this->kopi->bahan()->syncWithoutDetaching([
            $biji->id => ['jumlah_pakai' => 20],
        ]);

        $orderService = app(OrderService::class);
        $ticketService = app(TicketService::class);

        // Pesanan 3 porsi (butuh 60 gram)
        $pesanan1 = $orderService->buat($this->meja, 'Pemesan 1', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 3],
        ], SumberPesanan::Qr);

        // Sebelum konfirmasi, stok belum terpotong
        $this->assertSame(100.0, (float) $biji->fresh()->stok);

        // Konfirmasi -> stok terpotong 60 -> sisa 40, mutasi keluar_pesanan tercatat
        $orderService->catatPembayaran($pesanan1, MetodeBayar::Transfer, $this->kasir);
        $this->assertSame(40.0, (float) $biji->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'bahan_id' => $biji->id,
            'jenis' => JenisMutasiStok::KeluarPesanan->value,
            'pesanan_id' => $pesanan1->id,
        ]);

        // Stok kurang (sisa 40, pesan 3 porsi butuh 60) TIDAK memblokir pesanan
        $pesanan2 = $orderService->buat($this->meja, 'Pemesan 2', [
            ['menu_item_id' => $this->kopi->id, 'jumlah' => 3],
        ], SumberPesanan::Qr);
        $orderService->catatPembayaran($pesanan2, MetodeBayar::Transfer, $this->kasir);
        $this->assertSame(-20.0, (float) $biji->fresh()->stok);

        // Void pesanan1 lewat UI-17 sebelum tiket diterima -> stok kembali +60 (menjadi 40) & mutasi kembali_batal tercatat
        $this->actingAs($this->owner)
            ->post(route('log.void', $pesanan1), ['alasan' => 'Salah pesan'])
            ->assertRedirect(route('log.index'));

        $this->assertSame(40.0, (float) $biji->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'bahan_id' => $biji->id,
            'jenis' => JenisMutasiStok::KembaliBatal->value,
            'pesanan_id' => $pesanan1->id,
        ]);

        // Pesanan2 tiket sudah diterima -> jika dibatalkan, stok TIDAK dikembalikan
        /** @var Tiket $tiket2 */
        $tiket2 = $pesanan2->tiket()->firstOrFail();
        $ticketService->ubahStatus($tiket2, StatusTiket::Diterima, $this->barista);
        $orderService->batal($pesanan2, 'Batal setelah diterima', $this->owner);

        $this->assertSame(40.0, (float) $biji->fresh()->stok);
        $this->assertSame(0, MutasiStok::where('pesanan_id', $pesanan2->id)->where('jenis', JenisMutasiStok::KembaliBatal->value)->count());
    }
}
