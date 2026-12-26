<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'family_code' => ['required', 'string', 'max:12'],
            'username' => ['required', 'string', 'max:50'],
            'pin' => ['required', 'string', 'min:4', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'family_code.required' => 'Kode keluarga wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'pin.required' => 'PIN atau kata sandi wajib diisi.',
        ];
    }
}
