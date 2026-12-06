<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\GameEngine;
use App\Services\GameView;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Déroulement de la partie : le maître du jeu pilote (nuit, étapes, vote…),
 * les joueurs envoient leurs choix quand c'est leur tour.
 */
class GameFlowController extends Controller
{
    public function __construct(private GameEngine $engine, private GameView $view) {}

    /** Écran de la partie, rafraîchi en JavaScript : ne change que quand son contenu change. */
    public function state(Request $request, Game $game): JsonResponse
    {
        $html = view('games.live', $this->view->screen($game, $request->user()))->render();

        return response()->json(['hash' => md5($html), 'html' => $html]);
    }

    /** Un joueur fait son choix (cible de la nuit, vote, tir du chasseur…). */
    public function play(Request $request, Game $game): RedirectResponse
    {
        $error = $this->engine->transact($game, function (Game $game) use ($request) {
            $me = $game->players->firstWhere('user_id', $request->user()->id);
            if (! $me) {
                return 'Tu ne participes pas à cette partie.';
            }

            return $this->engine->submit($game, $me, $request->only(['target', 'targets', 'camp', 'infect', 'heal', 'poison']));
        });

        return $this->back($game, $error, 'Choix enregistré.');
    }

    public function night(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->beginNight($g));
    }

    public function next(Request $request, Game $game): RedirectResponse
    {
        $expected = $request->filled('expected') ? $request->integer('expected') : null;

        return $this->master($request, $game, fn (Game $g) => $this->engine->nextStep($g, $expected));
    }

    public function forceVictim(Request $request, Game $game): RedirectResponse
    {
        $id = $request->filled('player_id') ? $request->integer('player_id') : null;

        return $this->master($request, $game, fn (Game $g) => $this->engine->forceVictim($g, $id), 'Victime imposée aux loups.');
    }

    public function openVote(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->openVote($g));
    }

    public function closeVote(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->closeVote($g));
    }

    public function resolveTie(Request $request, Game $game): RedirectResponse
    {
        $id = $request->filled('player_id') ? $request->integer('player_id') : null;

        return $this->master($request, $game, fn (Game $g) => $this->engine->resolveTie($g, $id));
    }

    public function skipHunter(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->skipHunter($g));
    }

    public function eliminate(Request $request, Game $game): RedirectResponse
    {
        $id = $request->integer('player_id');

        return $this->master($request, $game, fn (Game $g) => $this->engine->eliminate($g, $id), 'Joueur éliminé.');
    }

    public function revive(Request $request, Game $game): RedirectResponse
    {
        $id = $request->integer('player_id');

        return $this->master($request, $game, fn (Game $g) => $this->engine->revive($g, $id), 'Joueur ressuscité.');
    }

    public function end(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->endGame($g), 'Partie terminée.');
    }

    /** Réservé au maître du jeu de cette partie. */
    private function master(Request $request, Game $game, Closure $action, ?string $success = null): RedirectResponse
    {
        abort_unless($game->isMaster($request->user()), 403, 'Seul le maître du jeu peut faire ça.');

        return $this->back($game, $this->engine->transact($game, $action), $success);
    }

    private function back(Game $game, ?string $error, ?string $success): RedirectResponse
    {
        $redirect = redirect()->route('games.show', $game);

        if ($error) {
            return $redirect->with('error', $error);
        }

        return $success ? $redirect->with('status', $success) : $redirect;
    }
}
