<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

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

            $known = config('loupgarou.roles');
            $roles = collect($this->input('roles', []));

            if ($roles->keys()->diff(array_keys($known))->isNotEmpty()) {
                $validator->errors()->add('roles', 'Rôle inconnu.');

                return;
            }

            $counts = $roles->map(fn ($n) => (int) $n)->filter(fn ($n) => $n > 0);

            // En mode Table, le maître du jeu est dans la pièce et parle à voix haute.
            if ($this->boolean('table_mode') && $this->boolean('auto_master')) {
                $validator->errors()->add('table_mode', 'Le mode Table se joue avec un maître du jeu humain, pas avec le maître automatique.');

                return;
            }

            // Ces rôles se jouent à la voix, avec un maître humain : pas en mode automatique.
            if ($this->boolean('auto_master')) {
                $manual = $counts->keys()->intersect(config('loupgarou.manual_roles'));
                if ($manual->isNotEmpty()) {
                    $labels = $manual->map(fn ($key) => $known[$key]['label'])->implode(', ');
                    $validator->errors()->add('roles', "Avec le maître du jeu automatique, ces rôles ne sont pas disponibles : $labels.");

                    return;
                }
            }

            // Limites propres à chaque rôle (ex. une seule voyante, 3 frères).
            foreach ($counts as $key => $n) {
                $label = $known[$key]['label'];
                $maxFor = $known[$key]['max'] ?? null;
                $step = $known[$key]['step'] ?? 1;

                if ($maxFor !== null && $n > $maxFor) {
                    $validator->errors()->add('roles', "$label : $maxFor maximum par partie.");

                    return;
                }
                if ($step > 1 && $n % $step !== 0) {
                    $validator->errors()->add('roles', "$label : le nombre doit être un multiple de $step.");

                    return;
                }
            }

            $total = $counts->sum();
            $max = (int) $this->input('max_players');

            if ($total !== $max) {
                $validator->errors()->add(
                    'roles',
                    "Le total des rôles ($total) doit être égal au nombre de places ($max)."
                );

                return;
            }

            $wolves = $counts->only(
                collect($known)->where('team', 'loups')->keys()->all()
            )->sum();

            if ($wolves < 1) {
                $validator->errors()->add('roles', 'Il faut au moins un loup-garou.');
            } elseif ($wolves >= $total) {
                $validator->errors()->add('roles', 'Il faut aussi des rôles du village.');
            }
        }];
    }

    /** @return array<int, array<string, int>> rôle => nombre, sans les zéros */
    public function roleCounts(): array
    {
        return collect($this->validated('roles'))
            ->map(fn ($n) => (int) $n)
            ->filter(fn ($n) => $n > 0)
            ->all();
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
            'roles.required' => 'Choisis les rôles de la partie.',
            'roles.*.integer' => 'Le nombre de chaque rôle doit être un entier.',
            'roles.*.min' => 'Le nombre de chaque rôle ne peut pas être négatif.',
        ];
    }
}
