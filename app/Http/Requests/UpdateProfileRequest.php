<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'pseudo' => [
                'required', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN_\- ]+$/u',
                Rule::unique('users', 'pseudo')->ignore($this->user()),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pseudo.required' => 'Choisis un pseudo.',
            'pseudo.min' => 'Le pseudo doit faire au moins 3 caractères.',
            'pseudo.max' => 'Le pseudo ne peut pas dépasser 20 caractères.',
            'pseudo.regex' => 'Le pseudo ne peut contenir que des lettres, chiffres, espaces, tirets et underscores.',
            'pseudo.unique' => 'Ce pseudo est déjà pris.',
            'avatar.image' => 'Le fichier doit être une image.',
            'avatar.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'avatar.max' => 'L\'image ne doit pas dépasser 2 Mo.',
            'avatar.dimensions' => 'L\'image est trop grande (6000 pixels de côté maximum).',
            'avatar.uploaded' => 'L\'image n\'a pas pu être envoyée (2 Mo maximum).',
        ];
    }
}
