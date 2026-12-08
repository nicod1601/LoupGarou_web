<?php

namespace App\Services;

/** Règles d'une composition de partie, communes à la création et à la modification des rôles. */
class Composition
{
    /**
     * Le premier problème d'une composition, ou null si elle est jouable.
     *
     * @param  array<string, mixed>  $roles  rôle => nombre de cartes
     */
    public function error(array $roles, int $places, bool $autoMaster): ?string
    {
        $known = config('loupgarou.roles');

        if (collect($roles)->keys()->diff(array_keys($known))->isNotEmpty()) {
            return 'Rôle inconnu.';
        }

        $counts = collect($this->counts($roles));

        // Ces rôles se jouent à la voix, avec un maître humain : pas en mode automatique.
        $manual = $counts->keys()->intersect(config('loupgarou.manual_roles'));
        if ($autoMaster && $manual->isNotEmpty()) {
            $labels = $manual->map(fn (string $key) => $known[$key]['label'])->implode(', ');

            return "Avec le maître du jeu automatique, ces rôles ne sont pas disponibles : $labels.";
        }

        // Limites propres à chaque rôle (ex. une seule voyante, 3 frères).
        foreach ($counts as $key => $n) {
            $label = $known[$key]['label'];
            $max = $known[$key]['max'] ?? null;
            $step = $known[$key]['step'] ?? 1;

            if ($max !== null && $n > $max) {
                return "$label : $max maximum par partie.";
            }
            if ($step > 1 && $n % $step !== 0) {
                return "$label : le nombre doit être un multiple de $step.";
            }
        }

        $total = $counts->sum();
        if ($total !== $places) {
            return "Le total des rôles ($total) doit être égal au nombre de places ($places).";
        }

        $wolves = $counts->only(collect($known)->where('team', 'loups')->keys()->all())->sum();
        if ($wolves < 1) {
            return 'Il faut au moins un loup-garou.';
        }
        if ($wolves >= $total) {
            return 'Il faut aussi des rôles du village.';
        }

        if ($counts->has('comedien') && collect(config('loupgarou.comedian_cards'))->diff($counts->keys())->isEmpty()) {
            return 'Le comédien a besoin d\'au moins une carte libre : retire un des rôles qu\'il peut jouer.';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $roles
     * @return array<string, int> rôle => nombre, sans les zéros
     */
    public function counts(array $roles): array
    {
        return collect($roles)->map(fn ($n) => (int) $n)->filter(fn (int $n) => $n > 0)->all();
    }
}
