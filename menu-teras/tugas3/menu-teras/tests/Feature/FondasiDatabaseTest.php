<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\LogAktivitas;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Resep;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use LogicException;
use Tests\TestCase;

class FondasiDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_menyimpan_username_huruf_kecil_dan_pin_terenkripsi(): void
    {
        $pengguna = Pengguna::create([
            'nama' => 'Budi Kasir',
            'username' => 'Budi.Kasir',
            'role' => Role::Kasir,
            'pin' => '4321',
            'is_owner_utama' => false,
            'akses_villa' => false,
            'aktif' => true,
        ]);

        $this->assertSame('budi.kasir', $pengguna->username);
        $this->assertNotSame('4321', $pengguna->getRawOriginal('pin_terenkripsi'));
        $this->assertSame('4321', Crypt::decryptString($pengguna->getRawOriginal('pin_terenkripsi')));
        $this->assertSame('4321', $pengguna->pin);

        $array = $pengguna->toArray();
        $this->assertArrayNotHasKey('pin_terenkripsi', $array);
        $this->assertArrayNotHasKey('pin', $array);
    }

    public function test_log_aktivitas_menolak_update_dan_delete(): void
    {
        $log = LogAktivitas::create([
            'pengguna_id' => null,
            'aksi' => 'akses_ditolak',
            'entitas' => 'sistem',
            'entitas_id' => null,
            'detail' => ['pesan' => '403'],
            'waktu' => now(),
        ]);

        $this->assertDatabaseHas('log_aktivitas', ['id' => $log->id, 'aksi' => 'akses_ditolak']);

        $this->expectException(LogicException::class);
        $log->update(['aksi' => 'diubah']);
    }

    public function test_log_aktivitas_menolak_delete(): void
    {
        $log = LogAktivitas::create([
            'pengguna_id' => null,
            'aksi' => 'akses_ditolak',
            'entitas' => 'sistem',
            'entitas_id' => null,
            'detail' => ['pesan' => '403'],
            'waktu' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_resep_primary_key_gabungan_dan_relasi_menu_bahan(): void
    {
        $kategori = KategoriMenu::create(['nama' => 'Kopi', 'urutan' => 1]);
        $menu = MenuItem::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Espresso',
            'harga' => 15000,
            'stasiun' => 'barista',
            'sold_out' => false,
            'aktif' => true,
        ]);
        $bahan = Bahan::create([
            'nama' => 'Biji Kopi',
            'satuan' => 'gram',
            'stok' => 1000,
            'stok_minimum' => 100,
            'harga_satuan' => 250,
        ]);

        Resep::create([
            'menu_item_id' => $menu->id,
            'bahan_id' => $bahan->id,
            'jumlah_pakai' => 18.5,
        ]);

        $this->assertCount(1, $menu->fresh()->bahan);
        $this->assertSame('18.500', $menu->fresh()->bahan->first()->pivot->jumlah_pakai);
    }

    public function test_seeder_mengisi_data_awal_lengkap(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(count(Role::cases()), Pengguna::count());
        $this->assertTrue(Pengguna::where('username', 'owner')->firstOrFail()->is_owner_utama);
        $this->assertTrue(Pengguna::where('username', 'owner')->firstOrFail()->akses_villa);
        $this->assertSame(10, Meja::count());
        $this->assertSame(3, KategoriMenu::count());
        $this->assertSame(10, MenuItem::count());
        $this->assertSame('5', Pengaturan::where('kunci', 'ambang_timer_kuning')->value('nilai'));
        $this->assertSame('10', Pengaturan::where('kunci', 'ambang_timer_merah')->value('nilai'));
        $this->assertSame('100', Pengaturan::where('kunci', 'nomor_pesanan_terakhir')->value('nilai'));
        $this->assertSame('testing', config('database.connections.pgsql.database'));
    }
}
