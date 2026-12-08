<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameRole;

/** Distribue les rôles et démarre une partie en attente. À appeler dans une transaction qui verrouille la partie. */
class GameLauncher
{
    public function __construct(private GameEngine $engine) {}

    /** Renvoie un message d'erreur, ou null si la partie est lancée. */
    public function launch(Game $game): ?string
    {
        if (! $game->isWaiting()) {
            return 'La partie a déjà commencé.';
        }

        $players = $game->players()->get();

        if ($players->count() !== $game->max_players) {
            return "Il manque des joueurs : {$players->count()}/{$game->max_players}.";
        }

        // Un paquet de cartes avec chaque rôle autant de fois que prévu, mélangé.
        $deck = $game->roles()->get()
            ->flatMap(fn (GameRole $r) => array_fill(0, $r->count, $r->role))
            ->shuffle()
            ->values();

        // Même en relance : on mélange aussi l'ordre des joueurs pour une distribution totalement aléatoire.
        $players = $players->shuffle()->values();

        if ($deck->count() !== $players->count()) {
            return 'La composition ne correspond pas au nombre de joueurs : modifie les rôles avant de lancer.';
        }

        foreach ($players as $i => $player) {
            $player->update(['role' => $deck[$i], 'is_alive' => true]);
        }

        // forceFill : `status` n'est volontairement pas assignable en masse.
        $game->forceFill(['status' => Game::STARTED, 'started_at' => now()])->save();
        $game->load(['players.user', 'roles']);

        // Le maître du jeu prend la main : état initial de la partie.
        $this->engine->begin($game);

        return null;
    }
}
