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
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
}
