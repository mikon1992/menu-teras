<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanMejaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9][A-Za-z0-9 _-]*$/',
                'unique:meja,nomor',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nomor.unique' => 'Nomor meja sudah digunakan.',
            'nomor.regex' => 'Nomor meja hanya boleh huruf, angka, spasi, tanda hubung, dan garis bawah.',
        ];
    }
}
