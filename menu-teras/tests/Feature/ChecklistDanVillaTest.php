<?php

namespace Tests\Feature;

use App\Enums\FrekuensiTugas;
use App\Enums\Role;
use App\Enums\StatusLaporanKerusakan;
use App\Models\LaporanKerusakan;
use App\Models\Pengguna;
use App\Models\SewaTempat;
use App\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChecklistDanVillaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $ownerBiasa;

    private Pengguna $ownerVilla;

    private Pengguna $kasir;

    private Pengguna $ob;

    private Pengguna $pegawai;

    private Pengguna $villaUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerBiasa = Pengguna::create([
            'nama' => 'Owner Biasa',
            'username' => 'owner_biasa_ops',
            'role' => Role::Owner,
            'pin' => '1234',
            'is_owner_utama' => false,
            'akses_villa' => false,
            'aktif' => true,
        ]);

        $this->ownerVilla = Pengguna::create([
            'nama' => 'Owner Villa',
            'username' => 'owner_villa_ops',
            'role' => Role::Owner,
            'pin' => '2345',
            'is_owner_utama' => false,
            'akses_villa' => true,
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Ops',
            'username' => 'kasir_ops',
            'role' => Role::Kasir,
            'pin' => '3456',
            'aktif' => true,
        ]);

        $this->ob = Pengguna::create([
            'nama' => 'OB Ops',
            'username' => 'ob_ops',
            'role' => Role::Ob,
            'pin' => '4567',
            'aktif' => true,
        ]);

        $this->pegawai = Pengguna::create([
            'nama' => 'Pegawai Ops',
            'username' => 'pegawai_ops',
            'role' => Role::Pegawai,
            'pin' => '5678',
            'aktif' => true,
        ]);

        $this->villaUser = Pengguna::create([
            'nama' => 'Staf Villa',
            'username' => 'staf_villa_ops',
            'role' => Role::Villa,
            'pin' => '6789',
            'akses_villa' => true,
            'aktif' => true,
        ]);
    }

    public function test_ac26_checklist_tugas_adhoc_kerusakan_dan_sewa_tempat(): void
    {
        // Owner membuat tugas harian untuk OB
        $this->actingAs($this->ownerBiasa)
            ->post(route('checklist.tugas.store'), [
                'judul' => 'Pel Lantai Teras',
                'frekuensi' => FrekuensiTugas::Harian->value,
                'role_target' => Role::Ob->value,
            ])
            ->assertSessionHasNoErrors();

        $tugasOb = Tugas::where('judul', 'Pel Lantai Teras')->firstOrFail();

        // Kasir boleh buat tugas ad-hoc, tetapi ditolak jika mencoba frekuensi harian
        $this->actingAs($this->kasir)
            ->post(route('checklist.tugas.store'), [
                'judul' => 'Beli Es Tambahan',
                'frekuensi' => FrekuensiTugas::Harian->value,
                'role_target' => Role::Pegawai->value,
            ])
            ->assertSessionHasErrors('frekuensi');

        $this->actingAs($this->kasir)
            ->post(route('checklist.tugas.store'), [
                'judul' => 'Lap Meja VIP',
                'frekuensi' => FrekuensiTugas::Adhoc->value,
                'role_target' => Role::Pegawai->value,
            ])
            ->assertSessionHasNoErrors();

        // OB centang tugas OB -> tercatat pegawai_id, tanggal, selesai = true
        $this->actingAs($this->ob)
            ->post(route('checklist.tugas.centang', $tugasOb))
            ->assertSessionHasNoErrors();

        // Pegawai tidak bisa centang tugas OB (403)
        $this->actingAs($this->pegawai)
            ->post(route('checklist.tugas.centang', $tugasOb))
            ->assertForbidden();

        $this->assertDatabaseHas('isian_tugas', [
            'tugas_id' => $tugasOb->id,
            'pegawai_id' => $this->ob->id,
            'selesai' => true,
        ]);

        // Owner melihat rekap pengerjaan
        $this->actingAs($this->ownerBiasa)
            ->get(route('checklist.index'))
            ->assertOk()
            ->assertSee('Pel Lantai Teras')
            ->assertSee('OB Ops');

        // Laporan kerusakan: pegawai membuat, non-owner tidak boleh ubah status, owner ubah status
        $this->actingAs($this->pegawai)
            ->post(route('checklist.kerusakan.store'), [
                'fasilitas' => 'Mesin Espresso',
                'deskripsi' => 'Tekanan uap turun',
            ])
            ->assertSessionHasNoErrors();

        $laporan = LaporanKerusakan::firstOrFail();
        $this->assertSame(StatusLaporanKerusakan::Baru, $laporan->status);

        $this->actingAs($this->kasir)
            ->patch(route('checklist.kerusakan.status', $laporan), [
                'status' => StatusLaporanKerusakan::Diproses->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->ownerBiasa)
            ->patch(route('checklist.kerusakan.status', $laporan), [
                'status' => StatusLaporanKerusakan::Diproses->value,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusLaporanKerusakan::Diproses, $laporan->fresh()->status);

        // Sewa tempat: kasir mencatat
        $this->actingAs($this->kasir)
            ->post(route('sewa.store'), [
                'penyewa' => 'Pak Andi',
                'unit' => 'Villa Melati',
                'tanggal_mulai' => '2026-12-20',
                'tanggal_selesai' => '2026-12-22',
                'tarif' => 2500000,
            ])
            ->assertSessionHasNoErrors();

        $sewa = SewaTempat::firstOrFail();
        $this->assertSame($this->kasir->id, $sewa->dicatat_oleh);
        $this->assertSame(2500000, $sewa->tarif);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'catat_sewa_tempat',
            'entitas' => 'sewa_tempat',
            'entitas_id' => $sewa->id,
        ]);
    }

    public function test_ac27_br11_operasional_villa_gate_akses_villa_dan_peran_role_villa(): void
    {
        // Owner tanpa flag akses_villa ditolak 403 dan tercatat
        $this->actingAs($this->ownerBiasa)
            ->get(route('villa.index'))
            ->assertForbidden();

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'akses_ditolak',
            'pengguna_id' => $this->ownerBiasa->id,
        ]);

        // Owner dengan flag akses_villa dapat mengelola tugas Villa
        $this->actingAs($this->ownerVilla)
            ->post(route('villa.tugas.store'), [
                'judul' => 'Cek Kolam Renang Villa',
                'frekuensi' => FrekuensiTugas::PerSewa->value,
            ])
            ->assertSessionHasNoErrors();

        $tugasVilla = Tugas::where('judul', 'Cek Kolam Renang Villa')->firstOrFail();
        $this->assertSame(Role::Villa->value, $tugasVilla->role_target);

        // Role villa dapat buka UI-13 dan menyelesaikan tugas Villa, tapi tidak bisa buat master tugas baru
        $this->actingAs($this->villaUser)
            ->get(route('villa.index'))
            ->assertOk()
            ->assertSee('Cek Kolam Renang Villa');

        $this->actingAs($this->villaUser)
            ->post(route('villa.tugas.store'), [
                'judul' => 'Tugas Ilegal',
                'frekuensi' => FrekuensiTugas::Harian->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->villaUser)
            ->post(route('villa.tugas.centang', $tugasVilla))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('isian_tugas', [
            'tugas_id' => $tugasVilla->id,
            'pegawai_id' => $this->villaUser->id,
            'selesai' => true,
        ]);
    }
}
