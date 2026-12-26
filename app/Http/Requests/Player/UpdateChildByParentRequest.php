<?php

namespace App\Http\Requests\Player;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChildByParentRequest extends FormRequest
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
            'avatar_key' => ['required', 'string', Rule::in($avatarKeys)],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
            'pin' => ['nullable', 'string', 'min:4', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'display_name.required' => 'Nama tampilan anak wajib diisi.',
            'avatar_key.in' => 'Avatar yang dipilih tidak valid.',
            'status.in' => 'Status akun tidak valid.',
            'pin.min' => 'PIN atau kata sandi baru minimal 4 karakter.',
        ];
    }
}
