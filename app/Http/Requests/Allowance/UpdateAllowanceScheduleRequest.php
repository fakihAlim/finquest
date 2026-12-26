<?php

namespace App\Http\Requests\Allowance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAllowanceScheduleRequest extends FormRequest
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
            'ends_at' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['active', 'paused'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal jadwal wajib diisi.',
            'amount.integer' => 'Nominal VRp harus berupa bilangan bulat.',
            'status.in' => 'Status jadwal tidak valid.',
        ];
    }
}
