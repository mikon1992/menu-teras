<?php

namespace App\Http\Requests\Pos;

use App\Enums\MetodeBayar;
use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatatPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pesanan = $this->route('pesanan');

        return $pesanan instanceof Pesanan
            && ($this->user()?->can('bayar', $pesanan) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            'versi' => ['required', 'integer', 'min:1'],
            'uang_diterima' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
            'versi.required' => 'Versi pesanan wajib dikirim.',
            'uang_diterima.integer' => 'Nominal uang diterima harus berupa angka.',
            'uang_diterima.min' => 'Nominal uang diterima tidak boleh negatif.',
        ];
    }
}
