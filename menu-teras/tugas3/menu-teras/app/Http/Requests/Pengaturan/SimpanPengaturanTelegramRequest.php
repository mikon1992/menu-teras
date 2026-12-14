<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPengaturanTelegramRequest extends FormRequest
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
            'token_telegram' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id_barista' => ['nullable', 'string', 'max:100'],
            'telegram_chat_id_kitchen' => ['nullable', 'string', 'max:100'],
            'telegram_chat_id_pramusaji' => ['nullable', 'string', 'max:100'],
            'telegram_chat_id_pengingat' => ['nullable', 'string', 'max:100'],
        ];
    }
}
