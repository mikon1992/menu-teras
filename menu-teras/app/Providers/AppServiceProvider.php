<?php

namespace App\Providers;

use App\Models\Pengguna;
use App\Policies\PenggunaPolicy;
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

        Gate::define('owner-utama', fn (Pengguna $pengguna): bool => $pengguna->aktif && $pengguna->is_owner_utama);

        Gate::define('akses-villa', fn (Pengguna $pengguna): bool => $pengguna->aktif && $pengguna->akses_villa);
    }
}
