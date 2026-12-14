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

    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'integer', 'exists:kategori_menu,id'],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'foto_path' => ['nullable', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'stasiun' => ['required', 'string', Rule::enum(Stasiun::class)],
            'sold_out' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus bertipe jpg, jpeg, png, atau webp.',
            'foto.max' => 'Foto maksimal 2 MB.',
            'urutan.integer' => 'Urutan harus berupa angka.',
        ];
    }
}
