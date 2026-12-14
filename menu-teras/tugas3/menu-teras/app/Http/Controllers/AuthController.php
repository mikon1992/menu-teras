<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Pengguna;
use App\Services\LogService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function tampilkanLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $username = mb_strtolower(trim($request->string('username')->toString()));
        $throttleKey = 'login:'.$username.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);

            LogService::catat('login_dibatasi', 'pengguna', null, [
                'username' => $username,
                'ip' => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
            ]);
        }

        $pengguna = Pengguna::query()
            ->where('username', $username)
            ->where('aktif', true)
            ->first();

        $pinMasuk = $request->string('pin')->toString();
        $pinValid = false;

        if ($pengguna !== null) {
            try {
                $pinTersimpan = Crypt::decryptString((string) $pengguna->getRawOriginal('pin_terenkripsi'));
                $pinValid = hash_equals($pinTersimpan, $pinMasuk);
            } catch (DecryptException) {
                $pinValid = false;
            }
        }

        if (! $pinValid) {
            RateLimiter::hit($throttleKey, 60);

            LogService::catat('login_gagal', 'pengguna', $pengguna?->id, [
                'username' => $username,
                'ip' => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'username' => 'Username atau PIN salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($pengguna);
        $request->session()->regenerate();

        LogService::catat(
            aksi: 'login',
            entitas: 'pengguna',
            entitasId: $pengguna->id,
            detail: [
                'username' => $pengguna->username,
                'role' => $pengguna->role->value,
            ],
            pengguna: $pengguna,
        );

        return redirect()->route($pengguna->role->ruteBeranda());
    }

    public function logout(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        if ($pengguna instanceof Pengguna) {
            LogService::catat(
                aksi: 'logout',
                entitas: 'pengguna',
                entitasId: $pengguna->id,
                detail: ['username' => $pengguna->username],
                pengguna: $pengguna,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('sukses', 'Anda berhasil keluar.');
    }
}
