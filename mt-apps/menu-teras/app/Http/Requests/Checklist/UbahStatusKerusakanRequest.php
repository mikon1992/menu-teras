<?php

namespace App\Http\Requests\Checklist;

use App\Enums\StatusLaporanKerusakan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UbahStatusKerusakanRequest extends FormRequest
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
            'status' => ['required', Rule::enum(StatusLaporanKerusakan::class)],
        ];
    }
}
