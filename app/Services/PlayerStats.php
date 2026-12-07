<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Statistiques d'un joueur, calculées à partir de ses parties terminées.
 * Les parties arrêtées par le maître du jeu ne comptent pas (personne ne les a gagnées ni perdues).
 */
class PlayerStats
{
    public function __construct(private GameEngine $engine) {}

    /**
     * @return array{
     *     played: int,
     *     wins: int,
     *     rate: ?int,
     *     survived: int,
     *     camps: array<string, array{label: string, played: int, wins: int}>,
     *     roles: Collection<int, array{role: string, label: string, count: int}>,
     *     recent: Collection<int, array{game: Game, role: string, label: string, won: bool}>
     * }
     */
    public function forUser(User $user): array
    {
        $entries = GamePlayer::query()
            ->where('user_id', $user->id)
            ->whereHas('game', fn ($q) => $q->where('status', Game::ENDED)->where('winner', '!=', 'maitre'))
            ->with('game')
            ->orderByDesc('id')
            ->get()
            ->map(fn (GamePlayer $p) => [
                'player' => $p,
                'camp' => $this->engine->campOf($p),
                'won' => $this->engine->isWinner($p->game, $p),
            ]);

        $played = $entries->count();
        $wins = $entries->where('won', true)->count();

        $camps = collect(config('loupgarou.teams'))->map(fn (string $label, string $team) => [
            'label' => $label,
            'played' => $entries->where('camp', $team)->count(),
            'wins' => $entries->where('camp', $team)->where('won', true)->count(),
        ])->all();

        return [
            'played' => $played,
            'wins' => $wins,
            'rate' => $played > 0 ? (int) round($wins * 100 / $played) : null,
            'survived' => $entries->filter(fn (array $e) => $e['player']->is_alive)->count(),
            'camps' => $camps,
            'roles' => $entries->countBy(fn (array $e) => $e['player']->role)
                ->sortDesc()
                ->take(5)
                ->map(fn (int $count, string $role) => [
                    'role' => $role,
                    'label' => config("loupgarou.roles.$role.label", $role),
                    'count' => $count,
                ])
                ->values(),
            'recent' => $entries->take(5)->map(fn (array $e) => [
                'game' => $e['player']->game,
                'role' => $e['player']->role,
                'label' => $e['player']->role_label,
                'won' => $e['won'],
            ])->values(),
        ];
    }
}
