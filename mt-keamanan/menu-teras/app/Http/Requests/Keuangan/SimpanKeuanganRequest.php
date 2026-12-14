<?php

namespace App\Http\Requests\Keuangan;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\SumberDana;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanKeuanganRequest extends FormRequest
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
            'jenis' => ['required', Rule::enum(JenisTransaksiKeuangan::class)],
            'sumber_dana' => ['required', Rule::enum(SumberDana::class)],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'sumber_dana.required' => 'Sumber dana wajib dipilih.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka bulat rupiah.',
            'jumlah.min' => 'Jumlah minimal Rp 1.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ];
    }
}
