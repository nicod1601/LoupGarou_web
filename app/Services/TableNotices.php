<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GamePlayer;
use Illuminate\Support\Collection;

/**
 * Mode Table : les infos qu'un joueur reçoit sans l'avoir demandée (il est amoureux, infecté, envoûté,
 * l'enfant sauvage devient loup) lui sont données par le maître du jeu, qui va le toucher en silence.
 * Son téléphone ne les affiche qu'une fois que le maître a validé « C'est fait ».
 *
 * Seul l'affichage change : les règles du jeu restent celles de GameEngine.
 */
class TableNotices
{
    public function __construct(private GameEngine $engine) {}

    /**
     * Toutes les infos à donner en touchant, déjà données ou non.
     *
     * @return Collection<int, array{key: string, id: int, player: GamePlayer, wolf: bool, text: string, master: string}>
     */
    public function all(Game $game): Collection
    {
        if (! $game->table_mode) {
            return collect();
        }

        $e = $this->engine;
        $notices = collect();

        $lovers = $e->get($game, 'lovers', []);
        foreach ($lovers as $id) {
            $partner = collect($lovers)->first(fn ($other) => $other !== $id);
            $notices->push([
                'key' => "lover:$id", 'id' => $id, 'wolf' => false,
                'text' => 'Amoureux de '.$e->label($game, $partner).' : si l\'un meurt, l\'autre aussi.',
                'master' => 'amoureux de '.$e->label($game, $partner),
            ]);
        }

        foreach ($game->players as $p) {
            if ($p->flag('infected')) {
                $notices->push([
                    'key' => "infected:{$p->id}", 'id' => $p->id, 'wolf' => true,
                    'text' => 'Infecté : tu joues maintenant avec les loups-garous.',
                    'master' => 'infecté, devient loup-garou',
                ]);
            }
            if ($p->role === 'enfant_sauvage' && $p->flag('wolf')) {
                $notices->push([
                    'key' => "wild:{$p->id}", 'id' => $p->id, 'wolf' => true,
                    'text' => 'Ton modèle est mort : tu es devenu loup-garou.',
                    'master' => 'son modèle est mort, devient loup-garou',
                ]);
            }
            if ($p->flag('charmed')) {
                $notices->push([
                    'key' => "charmed:{$p->id}", 'id' => $p->id, 'wolf' => false,
                    'text' => 'Envoûté par le joueur de flûte.',
                    'master' => 'envoûté',
                ]);
            }
        }

        return $notices
            ->map(fn (array $n) => $n + ['player' => $game->players->firstWhere('id', $n['id'])])
            ->filter(fn (array $n) => $n['player'] !== null)
            ->values();
    }

    /** @return Collection<int, array{key: string, id: int, player: GamePlayer, wolf: bool, text: string, master: string}> */
    public function pending(Game $game): Collection
    {
        $touched = $this->engine->get($game, 'touched', []);

        return $this->all($game)
            ->reject(fn (array $n) => in_array($n['key'], $touched, true) || ! $n['player']->is_alive)
            ->values();
    }

    /** @return Collection<int, array{key: string, id: int, player: GamePlayer, wolf: bool, text: string, master: string}> les infos déjà données à ce joueur */
    public function touchedFor(Game $game, GamePlayer $player): Collection
    {
        $touched = $this->engine->get($game, 'touched', []);

        return $this->all($game)
            ->filter(fn (array $n) => $n['player']->id === $player->id && in_array($n['key'], $touched, true))
            ->values();
    }

    /** Une info que ce joueur doit recevoir et n'a pas encore reçue (le maître ne l'a pas encore touché). */
    public function isWaiting(Game $game, GamePlayer $player, ?bool $wolf = null): bool
    {
        return $this->pending($game)->contains(
            fn (array $n) => $n['player']->id === $player->id && ($wolf === null || $n['wolf'] === $wolf)
        );
    }

    /** Le maître a touché le joueur : son téléphone peut maintenant afficher l'info. Renvoie une erreur ou null. */
    public function markTouched(Game $game, string $key): ?string
    {
        if (! $game->isOngoing()) {
            return 'La partie n\'est pas en cours.';
        }
        if (! $this->all($game)->contains('key', $key)) {
            return 'Rien à signaler à ce joueur.';
        }

        $touched = $this->engine->get($game, 'touched', []);
        if (! in_array($key, $touched, true)) {
            $this->engine->set($game, 'touched', [...$touched, $key]);
            $game->save();
        }

        return null;
    }
}
