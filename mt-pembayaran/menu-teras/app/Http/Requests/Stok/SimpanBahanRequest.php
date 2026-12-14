<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;

class SimpanBahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['nullable', 'numeric'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama bahan wajib diisi.',
            'satuan.required' => 'Satuan bahan wajib diisi.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'harga_satuan.required' => 'Harga satuan wajib diisi.',
            'harga_satuan.integer' => 'Harga satuan harus berupa angka bulat rupiah.',
        ];
    }
}
