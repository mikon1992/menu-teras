<?php

namespace App\Http\Requests\Pesanan;

use App\Models\Meja;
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
            'kode_meja' => ['required', 'string', 'exists:meja,kode_qr'],
            'website' => ['nullable', 'string', 'max:0'],
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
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
            'kode_meja.required' => 'Meja tidak valid.',
            'website.max' => 'Permintaan pesanan tidak valid.',
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'items.required' => 'Minimal harus memesan 1 item.',
            'items.min' => 'Minimal harus memesan 1 item.',
            'items.max' => 'Maksimal 30 baris item dalam satu pesanan.',
            'items.*.jumlah.min' => 'Jumlah item minimal 1.',
        ];
    }

    public function meja(): Meja
    {
        return Meja::query()
            ->where('kode_qr', $this->validated('kode_meja'))
            ->firstOrFail();
    }
}
