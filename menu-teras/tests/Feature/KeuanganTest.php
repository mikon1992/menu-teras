<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\Role;
use App\Enums\SumberDana;
use App\Models\Pengguna;
use App\Models\TransaksiKeuangan;
use App\Services\CashService;
use App\Services\KeuanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KeuanganTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = Pengguna::create([
            'nama' => 'Owner Keuangan',
            'username' => 'owner_keu',
            'role' => Role::Owner,
            'pin' => '1234',
            'aktif' => true,
        ]);

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Keuangan',
            'username' => 'kasir_keu',
            'role' => Role::Kasir,
            'pin' => '2345',
            'aktif' => true,
        ]);
    }

    public function test_hanya_owner_dapat_akses_keuangan_dan_sumber_dana_wajib_br12(): void
    {
        $this->actingAs($this->kasir)
            ->get(route('keuangan.index'))
            ->assertForbidden();

        // sumber_dana wajib diisi (BR-12)
        $this->actingAs($this->owner)
            ->post(route('keuangan.store'), [
                'jenis' => JenisTransaksiKeuangan::Pengeluaran->value,
                'sumber_dana' => '',
                'jumlah' => 10000,
                'keterangan' => 'Tanpa sumber dana',
            ])
            ->assertSessionHasErrors('sumber_dana');

        // Catat transaksi lewat rekening_bank berhasil tanpa perlu sesi kas
        $this->actingAs($this->owner)
            ->post(route('keuangan.store'), [
                'jenis' => JenisTransaksiKeuangan::Hpp->value,
                'sumber_dana' => SumberDana::RekeningBank->value,
                'jumlah' => 150000,
                'keterangan' => 'Belanja biji kopi',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('keuangan.index'));

        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'hpp',
            'sumber_dana' => 'rekening_bank',
            'jumlah' => 150000,
            'dicatat_oleh' => $this->owner->id,
        ]);
    }

    public function test_ac28_pengeluaran_dan_prive_laci_tidak_boleh_melebihi_saldo_laci(): void
    {
        $cashService = app(CashService::class);
        $sesi = $cashService->buka(100000, $this->kasir);

        // Setor modal ke laci +50.000 -> saldo laci menjadi 150.000
        $this->actingAs($this->owner)
            ->post(route('keuangan.store'), [
                'jenis' => JenisTransaksiKeuangan::Modal->value,
                'sumber_dana' => SumberDana::LaciKasir->value,
                'jumlah' => 50000,
                'keterangan' => 'Tambahan modal',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(150000, $cashService->saldoSeharusnya($sesi));

        // Coba pengeluaran 200.000 (> 150.000) -> ditolak dan menampilkan saldo laci saat ini
        $response = $this->actingAs($this->owner)
            ->post(route('keuangan.store'), [
                'jenis' => JenisTransaksiKeuangan::Pengeluaran->value,
                'sumber_dana' => SumberDana::LaciKasir->value,
                'jumlah' => 200000,
                'keterangan' => 'Melebihi saldo',
            ]);

        $response->assertSessionHasErrors('jumlah');
        $errors = session('errors');
        $this->assertStringContainsString('150.000', $errors->first('jumlah'));

        // Coba prive melebihi saldo via service -> ditolak dengan pesan saldo laci
        try {
            app(KeuanganService::class)->catat(
                JenisTransaksiKeuangan::Prive,
                SumberDana::LaciKasir,
                160000,
                'Ambil prive melebihi saldo',
                $this->owner,
            );
            $this->fail('Seharusnya menolak prive yang melebihi saldo laci.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('150.000', $e->errors()['jumlah'][0]);
        }

        // Pengeluaran valid <= saldo laci (40.000) -> berhasil dan saldo laci turun ke 110.000
        $this->actingAs($this->owner)
            ->post(route('keuangan.store'), [
                'jenis' => JenisTransaksiKeuangan::Pengeluaran->value,
                'sumber_dana' => SumberDana::LaciKasir->value,
                'jumlah' => 40000,
                'keterangan' => 'Beli galon air',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(110000, $cashService->saldoSeharusnya($sesi));
    }

    public function test_aturan_void_filter_br13_dan_tidak_dihitung_di_saldo_serta_ringkasan(): void
    {
        $cashService = app(CashService::class);
        $keuanganService = app(KeuanganService::class);

        $sesi = $cashService->buka(200000, $this->kasir);

        $transaksi = $keuanganService->catat(
            JenisTransaksiKeuangan::Pengeluaran,
            SumberDana::LaciKasir,
            75000,
            'Beli es batu',
            $this->owner,
        );

        $lain = $keuanganService->catat(
            JenisTransaksiKeuangan::Modal,
            SumberDana::RekeningBank,
            300000,
            'Setor modal bank',
            $this->owner,
        );

        $this->assertSame(125000, $cashService->saldoSeharusnya($sesi));

        // Tidak ada route hapus (BR-13)
        $deleteResp = $this->actingAs($this->owner)->delete("/owner/keuangan/{$transaksi->id}");
        $this->assertTrue(in_array($deleteResp->getStatusCode(), [404, 405], true));

        // Void tanpa alasan wajib ditolak
        $this->actingAs($this->owner)
            ->post(route('keuangan.void', $transaksi), ['alasan_void' => ''])
            ->assertSessionHasErrors('alasan_void');

        // Void dengan alasan valid -> mengisi dibatalkan_pada & alasan_void, dan saldo laci kembali 200.000
        $this->actingAs($this->owner)
            ->post(route('keuangan.void', $transaksi), ['alasan_void' => 'Salah nominal'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('keuangan.index'));

        $transaksi->refresh();
        $this->assertNotNull($transaksi->dibatalkan_pada);
        $this->assertSame('Salah nominal', $transaksi->alasan_void);
        $this->assertSame(200000, $cashService->saldoSeharusnya($sesi));

        // Filter daftar transaksi (tanggal, jenis, sumber_dana) & pastikan void tidak dihitung di ringkasan
        $hariIni = now()->timezone('Asia/Jakarta')->toDateString();

        $this->actingAs($this->owner)
            ->get(route('keuangan.index', [
                'tanggal_mulai' => $hariIni,
                'tanggal_selesai' => $hariIni,
                'jenis' => JenisTransaksiKeuangan::Pengeluaran->value,
                'sumber_dana' => SumberDana::LaciKasir->value,
            ]))
            ->assertOk()
            ->assertSee('Beli es batu')
            ->assertSee('Salah nominal')
            ->assertDontSee('Setor modal bank')
            ->assertViewHas('ringkasan', fn (array $r): bool => $r['pengeluaran'] === 0);

        // Transaksi tetap ada di database (tidak dihapus) dan tercatat log void
        $this->assertSame(2, TransaksiKeuangan::count());
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'void_keuangan',
            'entitas' => 'transaksi_keuangan',
            'entitas_id' => $transaksi->id,
        ]);

        // Re-void ditolak
        $this->expectException(ValidationException::class);
        $keuanganService->void($transaksi, 'Void ulang', $this->owner);
    }
}
