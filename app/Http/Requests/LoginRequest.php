<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pseudo' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'pseudo.required' => 'Entre ton pseudo.',
            'password.required' => 'Entre ton mot de passe.',
        ];
    }
}
