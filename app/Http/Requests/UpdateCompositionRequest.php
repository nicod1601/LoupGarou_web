<?php

namespace App\Http\Requests;

use App\Services\Composition;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('game')->isHost($this->user());
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $min = config('loupgarou.min_players');
        $max = config('loupgarou.max_players');

        return [
            'max_players' => ['required', 'integer', "min:$min", "max:$max"],
            'roles' => ['required', 'array'],
            'roles.*' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'reveal_dead_roles' => ['nullable', 'boolean'],
            'ghost_mode' => ['nullable', 'boolean'],
            'comedian_cards' => ['nullable', 'array', 'max:3'],
            'comedian_cards.*' => [Rule::in(config('loupgarou.comedian_cards'))],
            'start' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $error = app(Composition::class)->error(
                (array) $this->input('roles', []),
                (int) $this->input('max_players'),
                $this->route('game')->auto_master,
            );

            if ($error) {
                $validator->errors()->add('roles', $error);
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'max_players.min' => 'Il faut au moins :min joueurs.',
            'max_players.max' => 'Maximum :max joueurs.',
            'roles.required' => 'Choisis les rôles de la partie.',
            'comedian_cards.max' => 'Le comédien n\'a que trois cartes.',
        ];
    }
}
