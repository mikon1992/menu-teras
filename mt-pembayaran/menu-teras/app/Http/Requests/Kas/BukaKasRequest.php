<?php

namespace App\Http\Requests\Kas;

use Illuminate\Foundation\Http\FormRequest;

class BukaKasRequest extends FormRequest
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
            'modal_awal' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'modal_awal.required' => 'Modal awal wajib diisi.',
            'modal_awal.integer' => 'Modal awal harus berupa angka bulat rupiah.',
            'modal_awal.min' => 'Modal awal tidak boleh negatif.',
        ];
    }
}
