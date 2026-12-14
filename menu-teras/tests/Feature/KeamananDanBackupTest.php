<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Pengguna;
use App\Services\LogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class KeamananDanBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_database_harian_menjalankan_pg_dump_ke_disk_backup(): void
    {
        Storage::fake('backup');
        config(['filesystems.backup_disk' => 'backup']);

        Process::fake([
            '*' => Process::result(output: 'OK'),
        ]);

        $this->artisan('teras:backup-database')
            ->assertSuccessful();

        Process::assertRan(fn ($process): bool => is_array($process->command)
            && ($process->command[0] ?? '') === 'pg_dump');

        $files = Storage::disk('backup')->files();
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.sql', $files[0]);

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'backup_database',
            'entitas' => 'sistem',
        ]);
    }

    public function test_keamanan_dasar_throttle_publik_middleware_staf_dan_konfigurasi(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $publikRoutes = $routes->filter(fn (RoutingRoute $r): bool => in_array(
            $r->getName(),
            ['home', 'publik.masukan.store', 'publik.pesanan.store', 'publik.pesanan.show', 'publik.pesanan.update', 'publik.pesanan.batal'],
            true,
        ));

        $this->assertCount(6, $publikRoutes);
        foreach ($publikRoutes as $route) {
            $middlewares = $route->gatherMiddleware();
            $adaThrottle = collect($middlewares)->contains(fn (string $m): bool => str_starts_with($m, 'throttle:'));
            $this->assertTrue($adaThrottle, "Route publik {$route->getName()} wajib memakai throttle.");
        }

        $stafRoutes = $routes->filter(function (RoutingRoute $r): bool {
            $uri = $r->uri();

            return str_starts_with($uri, 'pos')
                || str_starts_with($uri, 'owner')
                || str_starts_with($uri, 'dapur')
                || str_starts_with($uri, 'antar')
                || str_starts_with($uri, 'bukti')
                || str_starts_with($uri, 'checklist')
                || str_starts_with($uri, 'sewa')
                || str_starts_with($uri, 'villa');
        });

        $this->assertGreaterThan(0, $stafRoutes->count());
        foreach ($stafRoutes as $route) {
            $middlewares = $route->gatherMiddleware();
            $this->assertContains('auth', $middlewares, "Route staf {$route->uri()} wajib memakai auth.");
            $adaRoleAtauGate = collect($middlewares)->contains(
                fn (string $m): bool => str_starts_with($m, 'role:') || str_starts_with($m, 'can:'),
            );
            $this->assertTrue($adaRoleAtauGate, "Route staf {$route->uri()} wajib memakai role atau can gate.");
        }

        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertIsString($envExample);
        $this->assertStringContainsString('APP_DEBUG=false', $envExample);

        $gitignore = file_get_contents(base_path('.gitignore'));
        $this->assertIsString($gitignore);
        $this->assertStringContainsString('.env', $gitignore);

        $pengguna = Pengguna::create([
            'nama' => 'Cek PIN',
            'username' => 'cek_pin_aman',
            'role' => Role::Kasir,
            'pin' => '432156',
            'aktif' => true,
        ]);

        $this->assertNotSame('432156', $pengguna->getRawOriginal('pin_terenkripsi'));
        $this->assertNotSame(config('app.key'), $pengguna->getRawOriginal('pin_terenkripsi'));
    }

    public function test_log_aktivitas_tolak_update(): void
    {
        $log = LogService::catat('uji_update', 'sistem');

        $this->expectException(LogicException::class);
        $log->update(['aksi' => 'ubah']);
    }

    public function test_log_aktivitas_tolak_delete(): void
    {
        $log = LogService::catat('uji_delete', 'sistem');

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
