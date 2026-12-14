<?php

namespace App\Providers;

use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Models\Tugas;
use App\Observers\TiketObserver;
use App\Policies\PenggunaPolicy;
use App\Policies\PesananPolicy;
use App\Policies\TiketPolicy;
use App\Policies\TugasPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGatesAndPolicies();
        $this->configureRateLimits();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );
    }

    protected function configureGatesAndPolicies(): void
    {
        Gate::policy(Pengguna::class, PenggunaPolicy::class);
        Gate::policy(Pesanan::class, PesananPolicy::class);
        Gate::policy(Tiket::class, TiketPolicy::class);
        Gate::policy(Tugas::class, TugasPolicy::class);

        Tiket::observe(TiketObserver::class);

        Gate::define('owner-utama', fn (Pengguna $pengguna): bool => $pengguna->aktif && $pengguna->is_owner_utama);

        Gate::define('akses-villa', fn (Pengguna $pengguna): bool => $pengguna->aktif && $pengguna->akses_villa);
    }

    protected function configureRateLimits(): void
    {
        $buatLimit = function (Request $request, int $perMinute, string $pesan): Limit {
            $cookieSesi = $request->cookie(config('session.cookie'));
            $idSesi = 'sesi-baru';
            if (is_string($cookieSesi) && $cookieSesi !== '') {
                try {
                    $idSesi = Crypt::decryptString($cookieSesi);
                } catch (DecryptException) {
                    Log::notice('Cookie sesi tidak valid saat menghitung batas permintaan.', [
                        'ip' => $request->ip(),
                    ]);
                    $idSesi = 'sesi-cookie-tidak-valid';
                }
            }

            return Limit::perMinute($perMinute)
                ->by(hash('sha256', $idSesi.'|'.$request->ip()))
                ->response(fn () => response($pesan, 429));
        };

        RateLimiter::for('publik-baca', fn (Request $request) => $buatLimit($request, 120, 'Terlalu banyak permintaan. Silakan coba lagi sebentar.'));
        RateLimiter::for('publik-status', fn (Request $request) => $buatLimit($request, 60, 'Terlalu sering memeriksa status. Silakan coba lagi sebentar.'));
        RateLimiter::for('pesanan-ubah', fn (Request $request) => $buatLimit($request, 10, 'Terlalu banyak perubahan pesanan. Silakan tunggu satu menit.'));
    }
}
