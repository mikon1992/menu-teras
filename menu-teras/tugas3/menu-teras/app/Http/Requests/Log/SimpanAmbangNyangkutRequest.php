<?php

namespace App\Http\Requests\Log;

use Illuminate\Foundation\Http\FormRequest;

class SimpanAmbangNyangkutRequest extends FormRequest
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
            'ambang_pesanan_nyangkut' => ['required', 'integer', 'min:1', 'max:1440'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ambang_pesanan_nyangkut.required' => 'Ambang waktu pesanan nyangkut wajib diisi.',
            'ambang_pesanan_nyangkut.integer' => 'Ambang waktu harus berupa angka bulat menit.',
            'ambang_pesanan_nyangkut.min' => 'Ambang waktu minimal 1 menit.',
        ];
    }
}
