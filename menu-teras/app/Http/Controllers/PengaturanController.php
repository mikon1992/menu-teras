<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pengaturan\SimpanPengaturanTelegramRequest;
use App\Models\Pengaturan;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $kunci = [
            'token_telegram',
            'telegram_chat_id_barista',
            'telegram_chat_id_kitchen',
            'telegram_chat_id_pramusaji',
            'telegram_chat_id_pengingat',
        ];

        $nilai = Pengaturan::query()
            ->whereIn('kunci', $kunci)
            ->pluck('nilai', 'kunci');

        $tokenAsli = (string) ($nilai->get('token_telegram') ?? '');

        return view('pengaturan.index', [
            'tokenTersamar' => $this->samarkanToken($tokenAsli),
            'punyaToken' => $tokenAsli !== '',
            'chatIds' => [
                'barista' => (string) ($nilai->get('telegram_chat_id_barista') ?? ''),
                'kitchen' => (string) ($nilai->get('telegram_chat_id_kitchen') ?? ''),
                'pramusaji' => (string) ($nilai->get('telegram_chat_id_pramusaji') ?? ''),
                'pengingat' => (string) ($nilai->get('telegram_chat_id_pengingat') ?? ''),
            ],
        ]);
    }

    public function update(SimpanPengaturanTelegramRequest $request): RedirectResponse
    {
        if ($request->filled('token_telegram')) {
            Pengaturan::updateOrCreate(
                ['kunci' => 'token_telegram'],
                ['nilai' => trim($request->string('token_telegram')->toString())],
            );
        }

        $daftarChat = [
            'telegram_chat_id_barista',
            'telegram_chat_id_kitchen',
            'telegram_chat_id_pramusaji',
            'telegram_chat_id_pengingat',
        ];

        foreach ($daftarChat as $kunci) {
            Pengaturan::updateOrCreate(
                ['kunci' => $kunci],
                ['nilai' => trim((string) $request->input($kunci, ''))],
            );
        }

        LogService::catat('ubah_pengaturan_telegram', 'pengaturan', null, [
            'token_diubah' => $request->filled('token_telegram'),
        ]);

        return redirect()
            ->route('pengaturan.index')
            ->with('sukses', 'Pengaturan Telegram berhasil disimpan.');
    }

    private function samarkanToken(string $token): string
    {
        if ($token === '') {
            return '';
        }

        $panjang = strlen($token);
        if ($panjang <= 8) {
            return str_repeat('*', $panjang);
        }

        return substr($token, 0, 4).str_repeat('*', $panjang - 8).substr($token, -4);
    }
}
