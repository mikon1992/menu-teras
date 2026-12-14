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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
        ];
    }
}
