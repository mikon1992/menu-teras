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
    private const BATAS_USERNAME = 10;

    private const DECAY_USERNAME = 900;

    private const BATAS_IP = 20;

    private const DECAY_IP = 60;

    public function tampilkanLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $username = mb_strtolower(trim($request->string('username')->toString()));
        $ip = (string) $request->ip();
        $kunciUsername = 'login:username:'.$username;
        $kunciIp = 'login:ip:'.$ip;

        $batas = [];

        if (RateLimiter::tooManyAttempts($kunciUsername, self::BATAS_USERNAME)) {
            $batas[] = 'username';
        }

        if (RateLimiter::tooManyAttempts($kunciIp, self::BATAS_IP)) {
            $batas[] = 'ip';
        }

        if ($batas !== []) {
            $detik = max(
                RateLimiter::availableIn($kunciUsername),
                RateLimiter::availableIn($kunciIp),
            );

            LogService::catat('login_dibatasi', 'pengguna', null, [
                'username' => $username,
                'ip' => $ip,
                'batas' => $batas,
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

        if ($pengguna === null || ! $this->pinValid($pengguna, $pinMasuk)) {
            RateLimiter::hit($kunciUsername, self::DECAY_USERNAME);
            RateLimiter::hit($kunciIp, self::DECAY_IP);

            LogService::catat('login_gagal', 'pengguna', $pengguna?->id, [
                'username' => $username,
                'ip' => $ip,
            ]);

            throw ValidationException::withMessages([
                'username' => 'Username atau PIN salah.',
            ]);
        }

        RateLimiter::clear($kunciUsername);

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

    private function pinValid(Pengguna $pengguna, string $pinMasuk): bool
    {
        try {
            $pinTersimpan = Crypt::decryptString((string) $pengguna->getRawOriginal('pin_terenkripsi'));

            return hash_equals($pinTersimpan, $pinMasuk);
        } catch (DecryptException) {
            return false;
        }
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
