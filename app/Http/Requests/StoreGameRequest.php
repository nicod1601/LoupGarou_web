<?php

namespace App\Http\Requests;

use App\Services\Composition;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGameRequest extends FormRequest
{
    public function rules(): array
    {
        $min = config('loupgarou.min_players');
        $max = config('loupgarou.max_players');
        $roleKeys = array_keys(config('loupgarou.roles'));

        return [
            'name' => ['required', 'string', 'min:3', 'max:40'],
            'max_players' => ['required', 'integer', "min:$min", "max:$max"],
            'auto_master' => ['nullable', 'boolean'],
            'master_id' => ['exclude_if:auto_master,1', 'required', 'integer', 'exists:users,id'],
            'creator_plays' => ['nullable', 'boolean'],
            'ghost_mode' => ['nullable', 'boolean'],
            'table_mode' => ['nullable', 'boolean'],
            'reveal_dead_roles' => ['nullable', 'boolean'],
            'comedian_cards' => ['nullable', 'array', 'max:3'],
            'comedian_cards.*' => [Rule::in(config('loupgarou.comedian_cards'))],
            'roles' => ['required', 'array'],
            'roles.*' => ['nullable', 'integer', 'min:0', 'max:'.$max],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // En mode Table, le maître du jeu est dans la pièce et parle à voix haute.
            if ($this->boolean('table_mode') && $this->boolean('auto_master')) {
                $validator->errors()->add('table_mode', 'Le mode Table se joue avec un maître du jeu humain, pas avec le maître automatique.');

                return;
            }

            $error = app(Composition::class)->error(
                (array) $this->input('roles', []),
                (int) $this->input('max_players'),
                $this->boolean('auto_master'),
            );

            if ($error) {
                $validator->errors()->add('roles', $error);
            }
        }];
    }

    /** @return array<string, int> rôle => nombre, sans les zéros */
    public function roleCounts(): array
    {
        return app(Composition::class)->counts($this->validated('roles'));
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Donne un nom à ta partie.',
            'name.min' => 'Le nom doit faire au moins 3 caractères.',
            'name.max' => 'Le nom ne peut pas dépasser 40 caractères.',
            'max_players.required' => 'Indique le nombre de places.',
            'max_players.min' => 'Il faut au moins :min joueurs.',
            'max_players.max' => 'Maximum :max joueurs.',
            'max_players.integer' => 'Le nombre de places doit être un nombre entier.',
            'master_id.required' => 'Choisis le maître du jeu.',
            'master_id.exists' => 'Ce maître du jeu n\'existe pas.',
            'comedian_cards.max' => 'Le comédien n\'a que trois cartes.',
            'roles.required' => 'Choisis les rôles de la partie.',
            'roles.*.integer' => 'Le nombre de chaque rôle doit être un entier.',
            'roles.*.min' => 'Le nombre de chaque rôle ne peut pas être négatif.',
        ];
    }
}
