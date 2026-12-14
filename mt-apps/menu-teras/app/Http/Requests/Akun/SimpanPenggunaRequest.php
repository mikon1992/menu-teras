<?php

namespace App\Http\Requests\Akun;

use App\Enums\Role;
use App\Models\Pengguna;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pengguna::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge([
                'username' => mb_strtolower(trim((string) $this->input('username'))),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('pengguna', 'username')],
            'role' => ['required', Rule::enum(Role::class)],
            'pin' => ['required', 'string', 'min:4', 'max:12', 'regex:/^\d+$/'],
            'akses_villa' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, tanda hubung, atau garis bawah.',
            'username.unique' => 'Username sudah digunakan.',
            'role.required' => 'Role wajib dipilih.',
            'pin.required' => 'PIN wajib diisi.',
            'pin.min' => 'PIN minimal 4 digit.',
            'pin.max' => 'PIN maksimal 12 digit.',
            'pin.regex' => 'PIN harus berupa angka.',
        ];
    }
}
