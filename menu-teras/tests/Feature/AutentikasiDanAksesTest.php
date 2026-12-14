<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AutentikasiDanAksesTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(
        Role $role,
        string $username,
        string $pin = '1234',
        bool $isOwnerUtama = false,
        bool $aksesVilla = false,
        bool $aktif = true,
    ): Pengguna {
        return Pengguna::create([
            'nama' => ucfirst($username),
            'username' => $username,
            'role' => $role,
            'pin' => $pin,
            'is_owner_utama' => $isOwnerUtama,
            'akses_villa' => $aksesVilla,
            'aktif' => $aktif,
        ]);
    }

    public function test_login_redirect_sesuai_role_dan_normalisasi_username(): void
    {
        $kasus = [
            [Role::Kasir, 'kasir_uji', 'pos.index'],
            [Role::Barista, 'barista_uji', 'dapur.index'],
            [Role::Kitchen, 'kitchen_uji', 'dapur.index'],
            [Role::Pramusaji, 'pramusaji_uji', 'antar.index'],
            [Role::Bukti, 'bukti_uji', 'bukti.index'],
            [Role::Owner, 'owner_uji', 'owner.dashboard'],
            [Role::Pegawai, 'pegawai_uji', 'checklist.index'],
            [Role::Ob, 'ob_uji', 'checklist.index'],
            [Role::Villa, 'villa_uji', 'checklist.index'],
        ];

        foreach ($kasus as [$role, $username, $ruteHarapan]) {
            $pengguna = $this->buatPengguna($role, $username, '246810');

            $response = $this->post(route('login.store'), [
                'username' => strtoupper($username),
                'pin' => '246810',
            ]);

            $response->assertRedirect(route($ruteHarapan));
            $this->assertAuthenticatedAs($pengguna);

            $this->post(route('logout'))
                ->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_ditolak_jika_pin_salah_atau_akun_nonaktif(): void
    {
        $this->buatPengguna(Role::Kasir, 'kasir_aktif', '111111', aktif: true);
        $this->buatPengguna(Role::Kasir, 'kasir_nonaktif', '222222', aktif: false);

        $this->post(route('login.store'), [
            'username' => 'kasir_nonaktif',
            'pin' => '222222',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'username' => 'kasir_aktif',
            'pin' => '999999',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_login_dibatasi_10_gagal_per_username_dalam_15_menit(): void
    {
        $this->buatPengguna(Role::Kasir, 'throttle_user', '123456');

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('login.store'), [
                'username' => 'throttle_user',
                'pin' => '999999',
            ])->assertSessionHasErrors('username');
        }

        $response = $this->post(route('login.store'), [
            'username' => 'throttle_user',
            'pin' => '123456',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();

        RateLimiter::clear('login:username:throttle_user');

        $this->post(route('login.store'), [
            'username' => 'throttle_user',
            'pin' => '123456',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_login_dibatasi_20_gagal_per_ip_dalam_1_menit(): void
    {
        $this->buatPengguna(Role::Kasir, 'ip_user', '123456');

        for ($i = 0; $i < 20; $i++) {
            $this->post(route('login.store'), [
                'username' => 'ghost_'.$i,
                'pin' => '000000',
            ])->assertSessionHasErrors('username');
        }

        $response = $this->post(route('login.store'), [
            'username' => 'ip_user',
            'pin' => '123456',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();

        RateLimiter::clear('login:ip:127.0.0.1');

        $this->post(route('login.store'), [
            'username' => 'ip_user',
            'pin' => '123456',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_throttle_username_dapat_diloginkan_setelah_15_menit(): void
    {
        $this->buatPengguna(Role::Kasir, 'window_user', '123456');

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('login.store'), [
                'username' => 'window_user',
                'pin' => '999999',
            ])->assertSessionHasErrors('username');
        }

        $this->post(route('login.store'), [
            'username' => 'window_user',
            'pin' => '123456',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(16)->minutes();

        $this->post(route('login.store'), [
            'username' => 'window_user',
            'pin' => '123456',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_throttle_ip_dapat_diloginkan_setelah_1_menit(): void
    {
        $this->buatPengguna(Role::Kasir, 'ip_window_user', '123456');

        for ($i = 0; $i < 20; $i++) {
            $this->post(route('login.store'), [
                'username' => 'ghost_ip_'.$i,
                'pin' => '000000',
            ])->assertSessionHasErrors('username');
        }

        $this->post(route('login.store'), [
            'username' => 'ip_window_user',
            'pin' => '123456',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post(route('login.store'), [
            'username' => 'ip_window_user',
            'pin' => '123456',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_pesan_login_generik_tanpa_membocorkan_keberadaan_username(): void
    {
        $this->buatPengguna(Role::Kasir, 'pengguna_genetik', '123456');

        $salah = $this->post(route('login.store'), [
            'username' => 'pengguna_genetik',
            'pin' => '000000',
        ]);

        $salah->assertSessionHasErrors('username');
        $this->assertSame('Username atau PIN salah.', session('errors')->first('username'));

        $tidakAda = $this->post(route('login.store'), [
            'username' => 'username_tidak_ada',
            'pin' => '000000',
        ]);

        $tidakAda->assertSessionHasErrors('username');
        $this->assertSame('Username atau PIN salah.', session('errors')->first('username'));
        $this->assertStringNotContainsString('tidak ditemukan', session('errors')->first('username'));
    }

    public function test_login_normalisasi_username_dan_spasi(): void
    {
        $pengguna = $this->buatPengguna(Role::Kasir, 'user_spasi', '123456');

        $this->post(route('login.store'), [
            'username' => '  USER_SPASI  ',
            'pin' => '123456',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_ac09_barista_buka_halaman_kasir_ditolak_403_dan_tercatat(): void
    {
        $barista = $this->buatPengguna(Role::Barista, 'barista_ac09');

        $response = $this->actingAs($barista)->get(route('pos.index'));

        $response->assertForbidden();

        $log = LogAktivitas::query()
            ->where('aksi', 'akses_ditolak')
            ->where('pengguna_id', $barista->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('barista', $log->detail['role'] ?? null);
        $this->assertStringContainsString('/pos', (string) ($log->detail['url'] ?? ''));
    }

    public function test_ac24_owner_biasa_buka_lihat_pin_ditolak_403_dan_tercatat(): void
    {
        $ownerBiasa = $this->buatPengguna(Role::Owner, 'owner_biasa', isOwnerUtama: false);
        $target = $this->buatPengguna(Role::Kasir, 'kasir_target', '7788');

        $this->actingAs($ownerBiasa)
            ->get(route('akun.index'))
            ->assertForbidden();

        $this->actingAs($ownerBiasa)
            ->get(route('akun.pin', $target))
            ->assertForbidden();

        $logs = LogAktivitas::query()
            ->where('aksi', 'akses_ditolak')
            ->where('pengguna_id', $ownerBiasa->id)
            ->get();

        $this->assertCount(2, $logs);
        $this->assertSame('owner', $logs->last()->detail['role'] ?? null);
        $this->assertStringContainsString('/pin', (string) ($logs->last()->detail['url'] ?? ''));
    }

    public function test_ac27_owner_tanpa_flag_villa_buka_modul_villa_ditolak_403_dan_tercatat(): void
    {
        $ownerTanpaVilla = $this->buatPengguna(Role::Owner, 'owner_no_villa', aksesVilla: false);
        $ownerDenganVilla = $this->buatPengguna(Role::Owner, 'owner_villa', aksesVilla: true);

        $this->actingAs($ownerTanpaVilla)
            ->get(route('villa.index'))
            ->assertForbidden();

        $log = LogAktivitas::query()
            ->where('aksi', 'akses_ditolak')
            ->where('pengguna_id', $ownerTanpaVilla->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('owner', $log->detail['role'] ?? null);
        $this->assertStringContainsString('/villa', (string) ($log->detail['url'] ?? ''));

        $this->actingAs($ownerDenganVilla)
            ->get(route('villa.index'))
            ->assertOk();
    }

    public function test_ac25_owner_utama_dapat_kelola_akun_lihat_pin_dan_nonaktifkan_pengguna(): void
    {
        $ownerUtama = $this->buatPengguna(
            Role::Owner,
            'owner_utama',
            '0000',
            isOwnerUtama: true,
            aksesVilla: true,
        );

        $this->actingAs($ownerUtama)
            ->get(route('akun.index'))
            ->assertOk();

        $this->actingAs($ownerUtama)
            ->post(route('akun.store'), [
                'nama' => 'Staf Baru',
                'username' => 'Staf.Baru',
                'role' => Role::Pegawai->value,
                'pin' => '556677',
                'akses_villa' => '1',
                'aktif' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('akun.index'));

        $staf = Pengguna::where('username', 'staf.baru')->firstOrFail();
        $this->assertTrue($staf->akses_villa);
        $this->assertTrue($staf->aktif);
        $this->assertSame('556677', $staf->pin);

        $this->actingAs($ownerUtama)
            ->put(route('akun.update', $staf), [
                'nama' => 'Staf Diubah',
                'username' => 'staf.baru',
                'role' => Role::Villa->value,
                'pin' => '',
                'akses_villa' => '1',
                'aktif' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('akun.index'));

        $staf->refresh();
        $this->assertSame('Staf Diubah', $staf->nama);
        $this->assertSame(Role::Villa, $staf->role);
        $this->assertSame('556677', $staf->pin);

        $this->actingAs($ownerUtama)
            ->get(route('akun.pin', $staf))
            ->assertOk()
            ->assertSee('556677');

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'lihat_pin',
            'entitas' => 'pengguna',
            'entitas_id' => $staf->id,
        ]);

        $this->actingAs($ownerUtama)
            ->patch(route('akun.toggle-aktif', $staf))
            ->assertRedirect(route('akun.index'));

        $this->assertFalse($staf->fresh()->aktif);
    }
}
