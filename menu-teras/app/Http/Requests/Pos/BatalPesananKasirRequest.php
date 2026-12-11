<?php

namespace App\Http\Requests\Pos;

use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;

class BatalPesananKasirRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pesanan = $this->route('pesanan');

        return $pesanan instanceof Pesanan
            && ($this->user()?->can('batal', $pesanan) ?? false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 3 karakter.',
        ];
    }
}
