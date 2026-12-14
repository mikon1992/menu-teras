<?php

namespace App\Http\Requests\Pos;

use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;

class UbahPesananKasirRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pesanan = $this->route('pesanan');

        return $pesanan instanceof Pesanan
            && ($this->user()?->can('ubah', $pesanan) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'alasan' => ['required', 'string', 'min:3', 'max:255'],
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
            'alasan.required' => 'Alasan perubahan pesanan wajib diisi.',
            'alasan.min' => 'Alasan perubahan minimal 3 karakter.',
            'items.required' => 'Minimal harus ada 1 item.',
        ];
    }
}
