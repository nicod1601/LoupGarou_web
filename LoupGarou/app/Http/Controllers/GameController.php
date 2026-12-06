<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGameRequest;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $games = Game::query()
            ->with(['master', 'creator'])
            ->withCount('players')
            ->latest()
            ->get();

        $userId = $request->user()->id;

        return view('games.index', [
            'open' => $games->where('status', Game::WAITING),
            'mine' => $games->filter(
                fn (Game $g) => $g->isStarted()
                    && ($g->master_id === $userId || $g->players()->where('user_id', $userId)->exists())
            ),
        ]);
    }

    public function create(Request $request)
    {
        return view('games.create', [
            'users' => User::orderBy('pseudo')->get(['id', 'pseudo']),
            'roles' => config('loupgarou.roles'),
            'teams' => config('loupgarou.teams'),
            'minPlayers' => config('loupgarou.min_players'),
            'maxPlayers' => config('loupgarou.max_players'),
        ]);
    }

    public function store(StoreGameRequest $request): RedirectResponse
    {
        $game = DB::transaction(function () use ($request) {
            $game = Game::create([
                'name' => $request->string('name')->trim()->toString(),
                'creator_id' => $request->user()->id,
                'master_id' => $request->integer('master_id'),
                'max_players' => $request->integer('max_players'),
            ]);

            foreach ($request->roleCounts() as $role => $count) {
                $game->roles()->create(['role' => $role, 'count' => $count]);
            }

            return $game;
        });

        return redirect()->route('games.show', $game)->with('status', 'Partie créée !');
    }

    public function show(Request $request, Game $game)
    {
        $game->load(['master', 'creator', 'roles', 'players.user']);

        $user = $request->user();
        $isMaster = $game->isMaster($user);
        $me = $game->players->firstWhere('user_id', $user->id);

        // Les places de la grille : joueurs inscrits + places libres, numérotées.
        $seats = collect(range(1, $game->max_players))
            ->map(fn (int $n) => $game->players->firstWhere('number', $n) ?? $n);

        return view('games.show', [
            'game' => $game,
            'seats' => $seats,
            'isMaster' => $isMaster,
            'me' => $me,
            'canJoin' => $game->isWaiting() && ! $me && ! $isMaster && ! $game->isFull(),
            'canDelete' => $isMaster || $user->id === $game->creator_id || $user->isAdmin(),
            'rolesConfig' => config('loupgarou.roles'),
        ]);
    }

    public function join(Request $request, Game $game): RedirectResponse
    {
        $user = $request->user();

        $error = DB::transaction(function () use ($game, $user) {
            // Verrouille la partie pour que deux joueurs ne prennent pas la même place.
            $game = Game::lockForUpdate()->findOrFail($game->id);

            if (! $game->isWaiting()) {
                return 'La partie a déjà commencé.';
            }
            if ($game->isMaster($user)) {
                return 'Tu es le maître du jeu de cette partie, tu ne peux pas y jouer.';
            }
            if ($game->hasPlayer($user)) {
                return 'Tu es déjà dans cette partie.';
            }

            $taken = $game->players()->pluck('number');
            if ($taken->count() >= $game->max_players) {
                return 'La partie est complète.';
            }

            // Plus petit numéro libre.
            $number = collect(range(1, $game->max_players))->diff($taken)->first();

            GamePlayer::create([
                'game_id' => $game->id,
                'user_id' => $user->id,
                'number' => $number,
            ]);

            return null;
        });

        return redirect()->route('games.show', $game)
            ->with($error ? 'error' : 'status', $error ?? 'Tu as rejoint la partie.');
    }

    public function leave(Request $request, Game $game): RedirectResponse
    {
        if (! $game->isWaiting()) {
            return redirect()->route('games.show', $game)->with('error', 'La partie a déjà commencé.');
        }

        $game->players()->where('user_id', $request->user()->id)->delete();

        return redirect()->route('games.index')->with('status', 'Tu as quitté la partie.');
    }

    public function start(Request $request, Game $game): RedirectResponse
    {
        abort_unless($game->isMaster($request->user()), 403, 'Seul le maître du jeu peut lancer la partie.');

        $error = DB::transaction(function () use ($game) {
            $game = Game::lockForUpdate()->findOrFail($game->id);

            if (! $game->isWaiting()) {
                return 'La partie a déjà commencé.';
            }

            $players = $game->players()->get();

            if ($players->count() !== $game->max_players) {
                return "Il manque des joueurs : {$players->count()}/{$game->max_players}.";
            }

            // Un paquet de cartes avec chaque rôle autant de fois que prévu, mélangé.
            $deck = $game->roles->flatMap(fn ($r) => array_fill(0, $r->count, $r->role))->shuffle()->values();

            foreach ($players as $i => $player) {
                $player->update(['role' => $deck[$i], 'is_alive' => true]);
            }

            // forceFill : `status` n'est volontairement pas assignable en masse.
            $game->forceFill(['status' => Game::STARTED, 'started_at' => now()])->save();

            return null;
        });

        return redirect()->route('games.show', $game)
            ->with($error ? 'error' : 'status', $error ?? 'La partie est lancée, les rôles ont été distribués !');
    }

    public function destroy(Request $request, Game $game): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || $user->id === $game->creator_id || $game->isMaster($user),
            403
        );

        $game->delete();

        return redirect()->route('games.index')->with('status', 'Partie supprimée.');
    }
}
