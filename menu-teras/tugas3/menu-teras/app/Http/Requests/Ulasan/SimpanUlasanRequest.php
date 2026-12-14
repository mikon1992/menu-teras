<?php

namespace App\Http\Requests\Ulasan;

use Illuminate\Foundation\Http\FormRequest;

class SimpanUlasanRequest extends FormRequest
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
            'nomor_pesanan' => ['required', 'string', 'max:50'],
            'item_pesanan_id' => ['required', 'integer', 'exists:item_pesanan,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_pesanan.required' => 'Nomor pesanan wajib diisi.',
            'item_pesanan_id.required' => 'Item pesanan wajib dipilih.',
            'rating.required' => 'Rating wajib dipilih.',
            'rating.integer' => 'Rating harus berupa angka 1 sampai 5.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 5.',
        ];
    }
}
