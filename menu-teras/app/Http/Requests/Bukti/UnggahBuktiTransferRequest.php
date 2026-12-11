<?php

namespace App\Http\Requests\Bukti;

use Illuminate\Foundation\Http\FormRequest;

class UnggahBuktiTransferRequest extends FormRequest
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
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_pesanan.required' => 'Nomor pesanan wajib diisi.',
            'foto.required' => 'Foto bukti transfer wajib dipilih.',
            'foto.file' => 'Berkas bukti transfer tidak valid.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
