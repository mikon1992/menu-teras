<?php

namespace App\Http\Requests\Checklist;

use App\Enums\FrekuensiTugas;
use App\Enums\Role;
use App\Models\Tugas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('buatAdhoc', Tugas::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $frekuensiRule = $this->user()?->role === Role::Kasir
            ? [Rule::in([FrekuensiTugas::Adhoc->value])]
            : [Rule::enum(FrekuensiTugas::class)];

        return [
            'judul' => ['required', 'string', 'max:150'],
            'frekuensi' => ['required', ...$frekuensiRule],
            'role_target' => ['required', Rule::enum(Role::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul tugas wajib diisi.',
            'frekuensi.required' => 'Frekuensi tugas wajib dipilih.',
            'frekuensi.in' => 'Kasir hanya dapat membuat tugas ad-hoc.',
            'role_target.required' => 'Role target wajib dipilih.',
        ];
    }
}
