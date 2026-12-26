<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class SavingsTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.integer' => 'Nominal VRp harus berupa bilangan bulat.',
            'amount.min' => 'Nominal minimal 1 VRp.',
            'idempotency_key.required' => 'Token transaksi tidak valid. Muat ulang halaman.',
        ];
    }
}
