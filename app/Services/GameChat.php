<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameMessage;
use App\Models\GamePlayer;
use App\Models\User;

/**
 * Tchat de la partie. Chaque groupe de joueurs qui se connaissent a son salon :
 * le village (tout le monde), les loups, les sœurs, les frères et les amoureux.
 * Les autres rôles n'ont pas de salon à eux.
 *
 * La nuit, personne ne parle, sauf les loups. Le maître du jeu et les fantômes lisent tout,
 * les joueurs éliminés lisent leurs salons sans pouvoir écrire. Le mode Table n'a pas de tchat :
 * tout le monde est dans la même pièce et les écrans restent sombres la nuit.
 */
class GameChat
{
    public const VILLAGE = 'village';

    public const WOLVES = 'loups';

    public const SISTERS = 'soeurs';

    public const BROTHERS = 'freres';

    public const LOVERS = 'amoureux';

    public function __construct(private GameEngine $engine) {}

    public function enabled(Game $game): bool
    {
        return $game->isStarted() && ! $game->table_mode;
    }

    /**
     * Ce que l'utilisateur voit du tchat : ses salons (avec la raison du verrou, s'il y en a une)
     * et les messages arrivés après `$after`. Sans message `$after`, ce sont les derniers.
     *
     * @return array{enabled: bool, channels: list<array<string, mixed>>, messages: list<array<string, mixed>>}
     */
    public function state(Game $game, User $user, int $after = 0): array
    {
        $game->loadMissing('players.user');
        [$me, $isMaster] = $this->viewer($game, $user);
        $keys = $this->channelsFor($game, $me, $isMaster);

        if ($keys === []) {
            return ['enabled' => false, 'channels' => [], 'messages' => []];
        }

        $query = GameMessage::where('game_id', $game->id)->whereIn('channel', $keys)->where('id', '>', $after);
        $rows = $after > 0
            ? $query->orderBy('id')->limit(100)->get()
            : $query->orderByDesc('id')->limit(100)->get()->reverse()->values();

        return [
            'enabled' => true,
            'channels' => array_map(fn (string $key) => [
                'key' => $key,
                'label' => config("loupgarou.chat.channels.$key.label"),
                'icon' => config("loupgarou.chat.channels.$key.icon"),
                'locked' => $this->lockReason($game, $me, $isMaster, $key),
            ], $keys),
            'messages' => $rows->map(fn (GameMessage $m) => [
                'id' => $m->id,
                'channel' => $m->channel,
                'author' => $m->game_player_id ? $this->engine->label($game, $m->game_player_id) : 'Maître du jeu',
                'mine' => $m->game_player_id === $me?->id,
                'body' => $m->body,
                'at' => $m->created_at->getTimestamp(),
            ])->all(),
        ];
    }

    /** Publie un message. Renvoie la raison du refus, ou null si c'est fait. */
    public function post(Game $game, User $user, string $channel, string $body): ?string
    {
        $game->loadMissing('players.user');
        [$me, $isMaster] = $this->viewer($game, $user);

        if (! in_array($channel, $this->channelsFor($game, $me, $isMaster), true)) {
            return "Tu n'as pas accès à ce salon.";
        }
        if ($reason = $this->lockReason($game, $me, $isMaster, $channel)) {
            return $reason;
        }

        // Une seule ligne, sans caractères de contrôle.
        $body = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $body));
        $max = (int) config('loupgarou.chat.max_length');

        if ($body === '') {
            return 'Écris un message.';
        }
        if (mb_strlen($body) > $max) {
            return "Message trop long ($max caractères maximum).";
        }

        GameMessage::create(['game_id' => $game->id, 'game_player_id' => $me?->id, 'channel' => $channel, 'body' => $body]);

        return null;
    }

    /**
     * Les salons que cet utilisateur voit.
     *
     * @return list<string>
     */
    public function channelsFor(Game $game, ?GamePlayer $me, bool $isMaster): array
    {
        if (! $this->enabled($game) || (! $me && ! $isMaster)) {
            return [];
        }

        // Le maître voit tout, et les fantômes aussi (comme pour les rôles).
        $seesAll = $isMaster || $this->isGhost($game, $me);
        $lovers = $this->engine->get($game, 'lovers', []);
        $role = fn (string $name) => $seesAll
            ? $game->players->contains('role', $name)
            : $me->role === $name;

        $channels = [self::VILLAGE];
        if ($seesAll || $this->engine->isWolf($me)) {
            $channels[] = self::WOLVES;
        }
        if ($role('soeurs')) {
            $channels[] = self::SISTERS;
        }
        if ($role('freres')) {
            $channels[] = self::BROTHERS;
        }
        // Cupidon désigne les amoureux en pleine nuit : ils n'en sont informés qu'à leur tour d'être réveillés,
        // leur salon n'apparaît donc pas avant le jour.
        if ($lovers !== [] && ($seesAll || (in_array($me->id, $lovers, true) && ! $this->isNight($game)))) {
            $channels[] = self::LOVERS;
        }

        return $channels;
    }

    /** Pourquoi cet utilisateur ne peut pas écrire dans ce salon (null : il peut). */
    public function lockReason(Game $game, ?GamePlayer $me, bool $isMaster, string $channel): ?string
    {
        if ($game->isEnded()) {
            return $channel === self::VILLAGE ? null : 'La partie est terminée.';
        }
        if ($me && ! $me->is_alive) {
            return 'Tu es éliminé : tu peux lire le tchat, mais plus y écrire.';
        }
        if ($isMaster && $channel !== self::VILLAGE) {
            return 'Le maître du jeu lit ce salon sans pouvoir y écrire.';
        }
        if ($this->isNight($game) && $channel !== self::WOLVES) {
            return 'Le village dort : la nuit, seuls les loups-garous peuvent parler.';
        }

        return null;
    }

    private function isNight(Game $game): bool
    {
        return $game->isOngoing() && $game->phase === GameEngine::PHASE_NIGHT;
    }

    private function isGhost(Game $game, ?GamePlayer $me): bool
    {
        return $me !== null && ! $me->is_alive && $game->ghost_mode && $game->isOngoing();
    }

    /** @return array{0: ?GamePlayer, 1: bool} le joueur (null pour le maître ou un spectateur) et s'il est maître */
    private function viewer(Game $game, User $user): array
    {
        return [$game->players->firstWhere('user_id', $user->id), $game->isMaster($user)];
    }
}
