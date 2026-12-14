<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;

class SimpanResepRequest extends FormRequest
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
            'bahan_id' => ['required', 'integer', 'exists:bahan,id'],
            'jumlah_pakai' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bahan_id.required' => 'Bahan wajib dipilih.',
            'jumlah_pakai.required' => 'Jumlah pakai wajib diisi.',
            'jumlah_pakai.gt' => 'Jumlah pakai harus lebih dari 0.',
        ];
    }
}
