<?php

namespace Tests\Feature;

use App\Console\Commands\BuatOwnerCommand;
use App\Enums\Role;
use App\Models\Pengguna;
use Database\Seeders\PenggunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SeederDanAkunTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_pengguna_baru_harus_pin_minimal_6_digit(): void
    {
        $owner = $this->buatOwnerUtama();

        $payload = [
            'nama' => 'Kasir Baru',
            'username' => 'kasir_baru',
            'role' => Role::Kasir->value,
            'pin' => '1234',
            'akses_villa' => '0',
            'aktif' => '1',
        ];

        $this->actingAs($owner)
            ->post(route('akun.store'), $payload)
            ->assertSessionHasErrors('pin');

        $this->assertDatabaseMissing('pengguna', ['username' => 'kasir_baru']);

        $payload['pin'] = '123456';

        $this->actingAs($owner)
            ->post(route('akun.store'), $payload)
            ->assertRedirect(route('akun.index'));

        $this->assertDatabaseHas('pengguna', ['username' => 'kasir_baru']);
    }

    public function test_pin_lama_dipastikan_minimal_6_digit_saat_edit(): void
    {
        $owner = $this->buatOwnerUtama();

        $target = Pengguna::create([
            'nama' => 'Kasir Target',
            'username' => 'kasir_target',
            'role' => Role::Kasir,
            'pin' => '111111',
            'is_owner_utama' => false,
            'akses_villa' => false,
            'aktif' => true,
        ]);

        $payload = [
            'nama' => $target->nama,
            'username' => $target->username,
            'role' => Role::Kasir->value,
            'pin' => '1234',
            'akses_villa' => '0',
            'aktif' => '1',
        ];

        $this->actingAs($owner)
            ->put(route('akun.update', $target), $payload)
            ->assertSessionHasErrors('pin');

        $payload['pin'] = '123456';

        $this->actingAs($owner)
            ->put(route('akun.update', $target), $payload)
            ->assertRedirect(route('akun.index'));

        $this->assertSame('123456', $target->fresh()->pin);
    }

    public function test_seeder_akun_tidak_jalankan_di_produksi(): void
    {
        app()->detectEnvironment(fn () => 'production');

        try {
            $this->artisan('db:seed', ['--class' => PenggunaSeeder::class, '--force' => true])
                ->assertSuccessful();
        } finally {
            app()->detectEnvironment(fn () => 'testing');
        }

        $this->assertSame(0, Pengguna::count());
    }

    public function test_seeder_tidak_mereset_pin_akun_lama_dan_lanjut_bisa_login(): void
    {
        $lama = Pengguna::create([
            'nama' => 'Owner Lama',
            'username' => 'owner',
            'role' => Role::Owner,
            'pin' => '0000',
            'is_owner_utama' => true,
            'akses_villa' => true,
            'aktif' => true,
        ]);

        $this->artisan('db:seed', ['--class' => PenggunaSeeder::class])
            ->assertSuccessful();

        $lama->refresh();

        $this->assertSame('0000', $lama->pin);
        $this->assertSame(6, strlen(Pengguna::where('username', 'kasir')->firstOrFail()->pin));

        $this->post(route('login.store'), [
            'username' => 'OWNER',
            'pin' => '0000',
        ])->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticatedAs($lama);
    }

    public function test_command_teras_buat_owner_membuat_akun_dan_tidak_menampilkan_pin(): void
    {
        $this->artisan(BuatOwnerCommand::class)
            ->expectsQuestion('Username', 'ownerbaru')
            ->expectsQuestion('PIN', '123456')
            ->assertExitCode(0);

        $pengguna = Pengguna::where('username', 'ownerbaru')->firstOrFail();

        $this->assertSame(Role::Owner, $pengguna->role);
        $this->assertTrue($pengguna->is_owner_utama);
        $this->assertSame('123456', $pengguna->pin);
        $this->assertStringNotContainsString('123456', Artisan::output());
    }

    public function test_command_menolak_pin_di_bawah_6_digit(): void
    {
        $this->artisan(BuatOwnerCommand::class)
            ->expectsQuestion('Username', 'ownerbaru')
            ->expectsQuestion('PIN', '12345')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('pengguna', ['username' => 'ownerbaru']);
    }
}
