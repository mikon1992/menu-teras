<?php

namespace App\Http\Requests\Pesanan;

use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UbahPesananPublikRequest extends FormRequest
{
    public function authorize(): bool
    {
        $nilai = $this->route('token') ?? $this->route('pesanan');
        $pesanan = $nilai instanceof Pesanan ? $nilai : null;

        if ($pesanan === null) {
            $nilai = (string) $nilai;
            $pesanan = Pesanan::query()->where('token_publik', $nilai)->first();

            if ($pesanan === null && ctype_digit($nilai)) {
                $pesanan = Pesanan::query()->find((int) $nilai);
            }
        }

        if (! $pesanan instanceof Pesanan) {
            return false;
        }

        /** @var array<int, int> $pesananIds */
        $pesananIds = $this->session()->get('pesanan_qr_ids', []);

        $punyaSesi = in_array($pesanan->id, $pesananIds, true);
        $baru = $pesanan->created_at->gt(now()->subMinute());

        return ($punyaSesi || $baru) && Gate::forUser(null)->allows('ubah', $pesanan);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_item,id'],
            'items.*.varian_id' => ['nullable', 'integer', 'exists:varian_menu,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'items.required' => 'Minimal harus memesan 1 item.',
            'items.min' => 'Minimal harus memesan 1 item.',
        ];
    }
}
