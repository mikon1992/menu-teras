<?php

namespace App\Http\Requests\Pesanan;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPesananPublikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'meja_id' => ['required', 'integer', 'exists:meja,id'],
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
            'meja_id.required' => 'Meja tidak valid.',
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'items.required' => 'Minimal harus memesan 1 item.',
            'items.min' => 'Minimal harus memesan 1 item.',
            'items.*.jumlah.min' => 'Jumlah item minimal 1.',
        ];
    }
}
