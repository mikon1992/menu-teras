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
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'foto_path' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'urutan' => ['nullable', 'integer', 'min:0'],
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
            'foto_path.file' => 'Foto harus berupa file.',
            'foto_path.image' => 'Foto harus berupa gambar.',
            'foto_path.mimes' => 'Foto harus jpg, jpeg, png, atau webp.',
            'foto_path.max' => 'Foto maksimal 2 MB.',
            'urutan.integer' => 'Urutan harus berupa angka bulat.',
        ];
    }

    /**
     * Dukungan nama field "foto" pada formulir lama/eksternal.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->hasFile('foto_path') && $this->hasFile('foto')) {
            $this->merge(['foto_path' => $this->file('foto')]);
        }
    }
}
