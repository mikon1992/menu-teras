<?php

use App\Http\Middleware\CekPenggunaAktif;
use App\Http\Middleware\CekRole;
use App\Models\Pengguna;
use App\Services\LogService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'aktif' => CekPenggunaAktif::class,
            'role' => CekRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 403 && ! $request->attributes->get('_log_403_tercatat')) {
                $request->attributes->set('_log_403_tercatat', true);

                $pengguna = $request->user();

                LogService::catat(
                    aksi: 'akses_ditolak',
                    entitas: 'akses',
                    entitasId: $pengguna instanceof Pengguna ? $pengguna->id : null,
                    detail: [
                        'url' => $request->fullUrl(),
                        'method' => $request->method(),
                        'role' => $pengguna instanceof Pengguna ? $pengguna->role->value : null,
                    ],
                    pengguna: $pengguna instanceof Pengguna ? $pengguna : null,
                );
            }

            return null;
        });
    })->create();
