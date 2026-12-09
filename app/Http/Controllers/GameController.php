<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGameRequest;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\GameRole;
use App\Models\User;
use App\Services\AutoMaster;
use App\Services\GameLauncher;
use App\Services\GameView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    public function __construct(private GameView $view, private AutoMaster $auto) {}

    public function index(Request $request)
    {
        $games = Game::query()
            ->with(['master', 'creator', 'players:id,game_id,user_id'])
            ->withCount('players')
            ->latest()
            ->get();

        $userId = $request->user()->id;

        return view('games.index', [
            'open' => $games->where('status', Game::WAITING),
            'mine' => $games->filter(
                fn (Game $g) => $g->isStarted()
                    && ($g->master_id === $userId
                        || ($g->auto_master && $g->creator_id === $userId)
                        || $g->players->contains('user_id', $userId))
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
            'manualRoles' => config('loupgarou.manual_roles'),
        ]);
    }

    public function store(StoreGameRequest $request): RedirectResponse
    {
        $game = DB::transaction(function () use ($request) {
            $auto = $request->boolean('auto_master');
            $game = Game::create([
                'name' => $request->string('name')->trim()->toString(),
                'creator_id' => $request->user()->id,
                'master_id' => $auto ? null : $request->integer('master_id'),
                'max_players' => $request->integer('max_players'),
                'ghost_mode' => $request->boolean('ghost_mode'),
                'auto_master' => $auto,
                'table_mode' => $request->boolean('table_mode'),
                'reveal_dead_roles' => $request->boolean('reveal_dead_roles'),
                'comedian_cards' => $request->input('comedian_cards'),
            ]);

            // Sans maître humain, le créateur peut prendre la première place.
            if ($auto && $request->boolean('creator_plays')) {
                GamePlayer::create(['game_id' => $game->id, 'user_id' => $request->user()->id, 'number' => 1]);
            }

            foreach ($request->roleCounts() as $role => $count) {
                $game->roles()->create(['role' => $role, 'count' => $count]);
            }

            return $game;
        });

        return redirect()->route('games.show', $game)->with('status', 'Partie créée !');
    }

    public function show(Request $request, Game $game)
    {
        $this->auto->tick($game);
        $screen = $this->view->screen($game, $request->user());

        return view('games.show', [
            'game' => $game,
            'html' => view('games.live', $screen)->render(),
            // Le tchat est réservé aux participants (le mode Table n'en a pas) ; la page demande ensuite
            // au serveur s'il est ouvert, la partie pouvant commencer pendant qu'elle est affichée.
            'chat' => ! $game->table_mode && ($game->isMaster($request->user()) || $game->hasPlayer($request->user())),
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

    public function start(Request $request, Game $game, GameLauncher $launcher): RedirectResponse
    {
        abort_unless($game->isHost($request->user()), 403, 'Seul le maître du jeu peut lancer la partie.');

        $error = DB::transaction(fn () => $launcher->launch(Game::lockForUpdate()->findOrFail($game->id)));

        return redirect()->route('games.show', $game)
            ->with($error ? 'error' : 'status', $error ?? 'La partie est lancée, les rôles ont été distribués !');
    }

    /**
     * Relance une partie terminée : mêmes joueurs (aux mêmes places), même composition et mêmes options.
     * L'hôte peut modifier les rôles avant de lancer ; ils seront redistribués au lancement.
     */
    public function relaunch(Request $request, Game $game): RedirectResponse
    {
        abort_unless($game->isHost($request->user()), 403, 'Seul le maître du jeu peut relancer la partie.');

        $result = DB::transaction(function () use ($game): Game|string {
            // Verrouille la partie pour qu'un double-clic ne crée pas deux nouvelles parties.
            $game = Game::lockForUpdate()->findOrFail($game->id);

            if (! $game->isEnded()) {
                return 'La partie doit être terminée pour être relancée.';
            }
            if ($game->nextGame) {
                return $game->nextGame;
            }

            $next = Game::create([
                'name' => $game->name,
                'creator_id' => $game->creator_id,
                'master_id' => $game->master_id,
                'max_players' => $game->max_players,
                'ghost_mode' => $game->ghost_mode,
                'auto_master' => $game->auto_master,
                'table_mode' => $game->table_mode,
                'reveal_dead_roles' => $game->reveal_dead_roles,
                'comedian_cards' => $game->comedian_cards,
            ]);
            $next->roles()->createMany(
                $game->roles->map(fn (GameRole $role) => ['role' => $role->role, 'count' => $role->count])->all()
            );
            foreach ($game->players as $player) {
                GamePlayer::create(['game_id' => $next->id, 'role' => null, 'is_alive' => true] + $player->only(['user_id', 'number', 'pseudo', 'avatar']));
            }

            $game->forceFill(['next_game_id' => $next->id])->save();

            return $next;
        });

        if (is_string($result)) {
            return redirect()->route('games.show', $game)->with('error', $result);
        }

        return redirect()->route($request->boolean('edit_roles') ? 'games.composition.edit' : 'games.show', $result)
            ->with('status', 'Nouvelle partie prête avec les mêmes joueurs : lance-la quand tout le monde est là.');
    }

    public function destroy(Request $request, Game $game): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || $user->id === $game->creator_id || $game->isMaster($user),
            403
        );

        $avatars = $game->players()->whereNotNull('avatar')->pluck('avatar');
        $game->delete();
        $avatars->each(fn (string $path) => GamePlayer::deleteUnusedAvatar($path));

        return redirect()->route('games.index')->with('status', 'Partie supprimée.');
    }
}
