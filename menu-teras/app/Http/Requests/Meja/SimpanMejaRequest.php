<?php

namespace App\Http\Requests\Meja;

use App\Models\Meja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanMejaRequest extends FormRequest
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
        $meja = $this->route('meja');
        $id = $meja instanceof Meja ? $meja->id : null;

        return [
            'nomor' => [
                'required',
                'string',
                'max:20',
                Rule::unique('meja', 'nomor')->ignore($id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor.required' => 'Nomor meja wajib diisi.',
            'nomor.max' => 'Nomor meja maksimal 20 karakter.',
            'nomor.unique' => 'Nomor meja sudah dipakai.',
        ];
    }
}
