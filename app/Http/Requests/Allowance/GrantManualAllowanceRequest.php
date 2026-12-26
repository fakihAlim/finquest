<?php

namespace App\Http\Requests\Allowance;

use Illuminate\Foundation\Http\FormRequest;

class GrantManualAllowanceRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:200'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal uang saku wajib diisi.',
            'amount.integer' => 'Nominal VRp harus berupa bilangan bulat tanpa desimal.',
            'amount.min' => 'Nominal uang saku minimal 1 VRp.',
            'idempotency_key.required' => 'Token keamanan transaksi tidak ditemukan. Muat ulang halaman.',
        ];
    }
}
