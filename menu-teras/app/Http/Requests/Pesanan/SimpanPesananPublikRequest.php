<?php

namespace App\Http\Requests\Pesanan;

use App\Models\Meja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SimpanPesananPublikRequest extends FormRequest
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
            'kode_meja' => ['nullable', 'string', 'max:64'],
            'meja_id' => ['nullable', 'integer'],
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_item,id'],
            'items.*.varian_id' => ['nullable', 'integer', 'exists:varian_menu,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'items.required' => 'Minimal harus memesan 1 item.',
            'items.min' => 'Minimal harus memesan 1 item.',
            'items.*.jumlah.min' => 'Jumlah item minimal 1.',
            'items.*.menu_item_id.required' => 'Item menu tidak valid.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('website')) {
                    $validator->errors()->add('website', 'Form tidak valid.');
                }

                if ($this->mejaOrNull() === null) {
                    $field = $this->filled('kode_meja') ? 'kode_meja' : 'meja_id';
                    $validator->errors()->add($field, 'Meja tidak dikenal.');
                }
            },
        ];
    }

    public function meja(): Meja
    {
        return $this->mejaOrNull() ?? throw new \RuntimeException('Meja tidak valid.');
    }

    private function mejaOrNull(): ?Meja
    {
        if ($this->filled('kode_meja')) {
            return Meja::query()
                ->where('kode_qr', $this->string('kode_meja')->toString())
                ->first();
        }

        if ($this->filled('meja_id')) {
            return Meja::query()->find($this->integer('meja_id'));
        }

        return null;
    }
}
