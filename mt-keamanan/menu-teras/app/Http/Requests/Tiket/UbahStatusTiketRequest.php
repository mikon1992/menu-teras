<?php

namespace App\Http\Requests\Tiket;

use App\Enums\StatusTiket;
use App\Models\Tiket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UbahStatusTiketRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tiket = $this->route('tiket');

        return $tiket instanceof Tiket
            && ($this->user()?->can('ubahStatus', $tiket) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StatusTiket::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tiket tujuan wajib diisi.',
        ];
    }
}
