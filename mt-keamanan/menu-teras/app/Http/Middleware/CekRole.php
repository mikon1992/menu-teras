<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use App\Services\LogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $pengguna = $request->user();

        if (! $pengguna instanceof Pengguna) {
            return redirect()->route('login');
        }

        if (! in_array($pengguna->role->value, $roles, true)) {
            $request->attributes->set('_log_403_tercatat', true);

            LogService::catat(
                aksi: 'akses_ditolak',
                entitas: 'akses',
                entitasId: $pengguna->id,
                detail: [
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'role' => $pengguna->role->value,
                    'role_dibutuhkan' => $roles,
                ],
                pengguna: $pengguna,
            );

            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
