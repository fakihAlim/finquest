<?php

namespace App\Http\Requests\Player;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChildRequest extends FormRequest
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
        $avatarKeys = array_column(config('finquest.avatars', []), 'key');

        return [
            'display_name' => ['required', 'string', 'min:2', 'max:80'],
            'login_username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/'],
            'pin' => ['required', 'string', 'min:4', 'max:32'],
            'avatar_key' => ['required', 'string', Rule::in($avatarKeys)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'consent_accepted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'display_name.required' => 'Nama tampilan anak wajib diisi.',
            'login_username.required' => 'Username anak wajib diisi.',
            'login_username.regex' => 'Username hanya boleh huruf, angka, titik, strip, atau garis bawah.',
            'pin.required' => 'PIN atau kata sandi anak wajib diisi.',
            'pin.min' => 'PIN atau kata sandi minimal 4 karakter.',
            'avatar_key.in' => 'Avatar yang dipilih tidak valid.',
            'consent_accepted.accepted' => 'Persetujuan orang tua wajib dicentang untuk membuat akun anak.',
        ];
    }
}
