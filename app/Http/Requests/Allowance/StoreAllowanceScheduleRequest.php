<?php

namespace App\Http\Requests\Allowance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAllowanceScheduleRequest extends FormRequest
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
            'player_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'frequency' => ['required', 'string', Rule::in(['weekly', 'monthly'])],
            'weekday' => ['nullable', 'required_if:frequency,weekly', 'integer', 'between:1,7'],
            'day_of_month' => ['nullable', 'required_if:frequency,monthly', 'integer', 'between:1,31'],
            'description' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'player_id.required' => 'Pilih penerima uang saku.',
            'amount.required' => 'Nominal jadwal wajib diisi.',
            'amount.integer' => 'Nominal VRp harus berupa bilangan bulat.',
            'amount.min' => 'Nominal jadwal minimal 1 VRp.',
            'frequency.in' => 'Frekuensi harus mingguan atau bulanan.',
            'weekday.required_if' => 'Pilih hari untuk jadwal mingguan.',
            'day_of_month.required_if' => 'Pilih tanggal untuk jadwal bulanan.',
            'starts_at.required' => 'Tanggal mulai wajib diisi.',
            'ends_at.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
        ];
    }
}
