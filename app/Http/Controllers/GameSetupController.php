<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCompositionRequest;
use App\Http\Requests\UpdateGamePlayerRequest;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Services\AvatarOptimizer;
use App\Services\Composition;
use App\Services\GameLauncher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Les réglages du maître du jeu : la composition avant le lancement, les noms et photos des joueurs. */
class GameSetupController extends Controller
{
    public function editComposition(Request $request, Game $game): View|RedirectResponse
    {
        abort_unless($game->isHost($request->user()), 403, 'Seul le maître du jeu peut modifier les rôles.');

        if (! $game->isWaiting()) {
            return redirect()->route('games.show', $game)->with('error', 'La partie a déjà commencé.');
        }

        $players = $game->players()->count();
        // « Lancer sans être au complet » : le nombre de places devient le nombre de joueurs présents.
        $launching = $request->boolean('lancer') && $players >= config('loupgarou.min_players');

        return view('games.composition', [
            'game' => $game,
            'players' => $players,
            'launching' => $launching,
            'places' => $launching ? $players : $game->max_players,
            'counts' => $game->roles->pluck('count', 'role')->all(),
            'roles' => config('loupgarou.roles'),
            'teams' => config('loupgarou.teams'),
            'minPlayers' => config('loupgarou.min_players'),
            'maxPlayers' => config('loupgarou.max_players'),
            'manualRoles' => config('loupgarou.manual_roles'),
        ]);
    }

    public function updateComposition(UpdateCompositionRequest $request, Game $game, Composition $composition, GameLauncher $launcher): RedirectResponse
    {
        $start = $request->boolean('start');

        $error = DB::transaction(function () use ($request, $game, $composition, $launcher, $start): ?string {
            $game = Game::lockForUpdate()->findOrFail($game->id);

            if (! $game->isWaiting()) {
                return 'La partie a déjà commencé.';
            }

            $places = $request->integer('max_players');
            $players = $game->players()->get();

            if ($players->count() > $places) {
                return "Il y a déjà {$players->count()} joueurs : il faut au moins autant de places.";
            }
            if ($start && $players->count() !== $places) {
                return 'Le nombre de joueurs a changé : vérifie la composition avant de lancer.';
            }

            // Les numéros doivent tenir dans le nouveau nombre de places (sinon la maison disparaît de la carte).
            if ($players->max('number') > $places) {
                foreach ($players->values() as $i => $player) {
                    $player->update(['number' => $i + 1]);
                }
            }

            $game->update([
                'max_players' => $places,
                'reveal_dead_roles' => $request->boolean('reveal_dead_roles'),
                'ghost_mode' => $request->boolean('ghost_mode'),
                'comedian_cards' => $request->input('comedian_cards'),
            ]);
            $game->roles()->delete();
            foreach ($composition->counts($request->validated('roles')) as $role => $count) {
                $game->roles()->create(['role' => $role, 'count' => $count]);
            }

            return $start ? $launcher->launch($game) : null;
        });

        if ($error) {
            return redirect()->route('games.composition.edit', ['game' => $game, 'lancer' => $start ? 1 : null])
                ->with('error', $error);
        }

        return redirect()->route('games.show', $game)
            ->with('status', $start ? 'La partie est lancée, les rôles ont été distribués !' : 'Composition enregistrée.');
    }

    public function editPlayers(Request $request, Game $game): View
    {
        abort_unless($game->isHost($request->user()), 403, 'Seul le maître du jeu peut modifier les joueurs.');

        return view('games.players', [
            'game' => $game,
            'players' => $game->players()->with('user')->get(),
        ]);
    }

    public function updatePlayer(UpdateGamePlayerRequest $request, Game $game, GamePlayer $player, AvatarOptimizer $avatars): RedirectResponse
    {
        $pseudo = $request->string('pseudo')->trim()->toString();
        $player->pseudo = $pseudo === '' || $pseudo === $player->user->pseudo ? null : $pseudo;

        $previous = $player->avatar;
        if ($request->hasFile('avatar')) {
            $player->avatar = $avatars->store($request->file('avatar'), 'game-avatars');
        } elseif ($request->boolean('reset_avatar')) {
            $player->avatar = null;
        }
        $player->save();

        if ($previous !== $player->avatar) {
            GamePlayer::deleteUnusedAvatar($previous);
        }

        return redirect()->route('games.players.edit', $game)->with('status', "Maison n°{$player->number} mise à jour.");
    }
}
