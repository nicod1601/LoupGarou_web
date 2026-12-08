<?php

namespace App\Http\Requests;

use App\Models\GamePlayer;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Le maître du jeu change le pseudo et la photo d'un joueur, pour cette partie seulement. */
class UpdateGamePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('game')->isHost($this->user());
    }

    /** Une erreur reste attachée au formulaire du joueur concerné. */
    protected function prepareForValidation(): void
    {
        $this->errorBag = 'player'.$this->route('player')->id;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'pseudo' => ['nullable', 'string', 'min:3', 'max:20', 'regex:/^[\pL\pN_\- ]+$/u'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'reset_avatar' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $player = $this->route('player');
            $name = $this->string('pseudo')->trim()->toString() ?: $player->user->pseudo;

            $taken = $this->route('game')->players()->with('user')->whereKeyNot($player->id)->get()
                ->contains(fn (GamePlayer $other) => Str::lower($other->display_name) === Str::lower($name));

            if ($taken) {
                $validator->errors()->add('pseudo', 'Un autre joueur de la partie porte déjà ce nom.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pseudo.min' => 'Le pseudo doit faire au moins 3 caractères.',
            'pseudo.max' => 'Le pseudo ne peut pas dépasser 20 caractères.',
            'pseudo.regex' => 'Le pseudo ne peut contenir que des lettres, chiffres, espaces, tirets et underscores.',
            'avatar.image' => 'Le fichier doit être une image.',
            'avatar.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'avatar.max' => 'L\'image ne doit pas dépasser 2 Mo.',
            'avatar.dimensions' => 'L\'image est trop grande (6000 pixels de côté maximum).',
            'avatar.uploaded' => 'L\'image n\'a pas pu être envoyée (2 Mo maximum).',
        ];
    }
}
