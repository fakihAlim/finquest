<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OpenDepositRequest extends FormRequest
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
            'tenor_days' => ['required', 'integer', Rule::in([7, 14, 30, 60])],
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
            'tenor_days.required' => 'Pilih tenor deposito.',
            'tenor_days.in' => 'Tenor yang tersedia hanya 7, 14, 30, atau 60 hari.',
            'amount.required' => 'Nominal deposito wajib diisi.',
            'amount.integer' => 'Nominal VRp harus berupa bilangan bulat.',
            'amount.min' => 'Nominal deposito minimal 1 VRp.',
            'idempotency_key.required' => 'Token transaksi tidak valid. Muat ulang halaman.',
        ];
    }
}
