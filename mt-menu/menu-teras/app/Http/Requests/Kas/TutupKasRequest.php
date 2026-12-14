<?php

namespace App\Http\Requests\Kas;

use Illuminate\Foundation\Http\FormRequest;

class TutupKasRequest extends FormRequest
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
            'uang_fisik' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'uang_fisik.required' => 'Jumlah uang fisik di laci wajib diisi.',
            'uang_fisik.integer' => 'Uang fisik harus berupa angka bulat rupiah.',
            'uang_fisik.min' => 'Uang fisik tidak boleh negatif.',
        ];
    }
}
