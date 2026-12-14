<?php

namespace App\Http\Requests\Log;

use Illuminate\Foundation\Http\FormRequest;

class VoidPesananNyangkutRequest extends FormRequest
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
            'alasan' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan pembatalan (void) wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 3 karakter.',
        ];
    }
}
