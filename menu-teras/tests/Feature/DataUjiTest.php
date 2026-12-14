<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\ItemPesanan;
use App\Models\KategoriMenu;
use App\Models\LogAktivitas;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Services\SinkronAppsScript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataUjiTest extends TestCase
{
    use RefreshDatabase;

    private Meja $meja;

    private MenuItem $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $kategori = KategoriMenu::create(['nama' => 'Makanan', 'urutan' => 1]);

        $this->menu = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Es Kopi Uji',
            'harga' => 20000,
            'stasiun' => Stasiun::Barista,
            'sold_out' => false,
            'aktif' => true,
        ]);

        $this->meja = Meja::create([
            'nomor' => '1',
            'kode_qr' => 'QR-DATA-UJI',
        ]);
    }

    private function buatOwnerUtama(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Owner Uji',
            'username' => 'owner_uji',
            'role' => Role::Owner,
            'pin' => '123456',
            'is_owner_utama' => true,
            'akses_villa' => true,
            'aktif' => true,
        ]);
    }

    private function buatPesanan(string $nomor, bool $isUji): Pesanan
    {
        $pesanan = Pesanan::create([
            'nomor_pesanan' => $nomor,
            'meja_id' => $this->meja->id,
            'nama_pemesan' => $isUji ? 'Tamu Uji' : 'Tamu Real',
            'sumber' => SumberPesanan::Qr,
            'status' => StatusPesanan::MenungguKonfirmasi,
            'status_bayar' => StatusBayar::BelumBayar,
            'total' => 20000,
            'is_uji' => $isUji,
        ]);

        $item = ItemPesanan::create([
            'pesanan_id' => $pesanan->id,
            'tiket_id' => null,
            'menu_item_id' => $this->menu->id,
            'varian_id' => null,
            'nama_item' => 'Es Kopi Uji',
            'nama_varian' => null,
            'jumlah' => 1,
            'harga_satuan' => 20000,
            'catatan' => null,
        ]);

        $tiket = Tiket::create([
            'pesanan_id' => $pesanan->id,
            'stasiun' => Stasiun::Barista,
            'status' => StatusTiket::Baru,
            'waktu_baru' => now(),
        ]);

        $item->update(['tiket_id' => $tiket->id]);

        return $pesanan->fresh(['itemPesanan', 'tiket']);
    }

    public function test_hapus_data_uji_hanya_menghapus_pesanan_uji_dan_panggil_sinkron(): void
    {
        $owner = $this->buatOwnerUtama();
        $real = $this->buatPesanan('ORD-9001', false);
        $uji = $this->buatPesanan('ORD-9002', true);
        $ujiLagi = $this->buatPesanan('ORD-9003', true);

        $sinkron = new class extends SinkronAppsScript
        {
            /** @var array<int, int> */
            public array $ids = [];

            public function hapusUntukPesanan(array $idPesanan): void
            {
                $this->ids = $idPesanan;
            }
        };
        $this->instance(SinkronAppsScript::class, $sinkron);

        $response = $this->actingAs($owner)->post(route('data-uji.hapus'), [
            'konfirmasi' => 'HAPUS',
        ]);

        $response->assertRedirect(route('data-uji.index'))
            ->assertSessionHas('sukses');

        $this->assertSame([$uji->id, $ujiLagi->id], $sinkron->ids);

        foreach ([$uji, $ujiLagi] as $pesananUji) {
            $this->assertDatabaseMissing('pesanan', ['id' => $pesananUji->id]);
            $this->assertDatabaseMissing('item_pesanan', ['pesanan_id' => $pesananUji->id]);
            $this->assertDatabaseMissing('tiket', ['pesanan_id' => $pesananUji->id]);
        }

        $this->assertDatabaseHas('pesanan', ['id' => $real->id]);
        $this->assertDatabaseHas('item_pesanan', ['pesanan_id' => $real->id]);
        $this->assertDatabaseHas('tiket', ['pesanan_id' => $real->id]);

        $log = LogAktivitas::query()->where('aksi', 'hapus_data_uji')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame(2, $log->detail['jumlah_pesanan']);
        $this->assertSame([$uji->id, $ujiLagi->id], $log->detail['id_pesanan']);
    }

    public function test_halaman_data_uji_menampilkan_jumlah_pesanan_uji(): void
    {
        $owner = $this->buatOwnerUtama();

        $this->buatPesanan('ORD-9003', false);
        $this->buatPesanan('ORD-9004', true);
        $this->buatPesanan('ORD-9005', true);

        $this->actingAs($owner)
            ->get(route('data-uji.index'))
            ->assertOk()
            ->assertViewHas('jumlahPesananUji', 2)
            ->assertSee('Hapus data uji');
    }

    public function test_owner_biasa_ditolak_403_dan_tercatat(): void
    {
        $ownerBiasa = Pengguna::create([
            'nama' => 'Owner Biasa',
            'username' => 'owner_biasa',
            'role' => Role::Owner,
            'pin' => '654321',
            'is_owner_utama' => false,
            'akses_villa' => false,
            'aktif' => true,
        ]);

        $real = $this->buatPesanan('ORD-9006', false);
        $uji = $this->buatPesanan('ORD-9007', true);

        $this->actingAs($ownerBiasa)
            ->get(route('data-uji.index'))
            ->assertForbidden();

        $this->actingAs($ownerBiasa)
            ->post(route('data-uji.hapus'), ['konfirmasi' => 'HAPUS'])
            ->assertForbidden();

        $this->assertDatabaseHas('pesanan', ['id' => $real->id]);
        $this->assertDatabaseHas('pesanan', ['id' => $uji->id]);

        $log = LogAktivitas::query()
            ->where('aksi', 'akses_ditolak')
            ->where('pengguna_id', $ownerBiasa->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('owner', $log->detail['role'] ?? null);
    }

    public function test_konfirmasi_bukan_hapus_tidak_menghapus_satu_pun(): void
    {
        $owner = $this->buatOwnerUtama();
        $uji = $this->buatPesanan('ORD-9008', true);

        $this->actingAs($owner)
            ->post(route('data-uji.hapus'), ['konfirmasi' => 'hapus'])
            ->assertSessionHasErrors('konfirmasi');

        $this->assertDatabaseHas('pesanan', ['id' => $uji->id]);
        $this->assertDatabaseMissing('log_aktivitas', ['aksi' => 'hapus_data_uji']);
    }
}
