<?php

namespace App\Http\Requests\Menu;

use App\Enums\Stasiun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanMenuItemRequest extends FormRequest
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
            'kategori_id' => ['required', 'integer', 'exists:kategori_menu,id'],
            'nama' => ['required', 'string', 'max:120'],
            'harga' => ['required', 'integer', 'min:0'],
            'stasiun' => ['required', Rule::enum(Stasiun::class)],
            'sold_out' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'nama.required' => 'Nama menu wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka bulat rupiah.',
            'stasiun.required' => 'Stasiun wajib dipilih.',
        ];
    }
}
