<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\AutoMaster;
use App\Services\GameEngine;
use App\Services\GameView;
use App\Services\TableNotices;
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
    public function __construct(private GameEngine $engine, private GameView $view, private AutoMaster $auto) {}

    /** Écran de la partie, rafraîchi en JavaScript : ne change que quand son contenu change. */
    public function state(Request $request, Game $game): JsonResponse
    {
        // Maître automatique : chaque rafraîchissement d'un écran fait avancer la partie si c'est l'heure.
        $this->auto->tick($game);

        $html = view('games.live', $this->view->screen($game, $request->user()))->render();

        // `now` (hors du HTML, donc hors du hash) recale l'horloge du navigateur pour le minuteur.
        return response()->json(['hash' => md5($html), 'html' => $html, 'now' => now()->getTimestamp()]);
    }

    /** Un joueur fait son choix (cible de la nuit, vote, tir du chasseur…). */
    public function play(Request $request, Game $game): RedirectResponse
    {
        $error = $this->engine->transact($game, function (Game $game) use ($request) {
            $me = $game->players->firstWhere('user_id', $request->user()->id);
            if (! $me) {
                return 'Tu ne participes pas à cette partie.';
            }

            // Égalité sans maître humain : les ex æquo se départagent au pierre-feuille-ciseaux.
            if ($game->auto_master && $game->phase === GameEngine::PHASE_TIE) {
                return $this->auto->submitDuel($game, $me, $request->string('rps')->toString());
            }

            return $this->engine->submit($game, $me, $request->only(['target', 'targets', 'camp', 'infect', 'heal', 'poison', 'card', 'pass', 'candidate']));
        });

        // Pas de bandeau de succès : la consigne confirme déjà le choix, et un bandeau allumé la nuit
        // montrerait aux voisins qui vient d'agir.
        return $this->back($game, $error, null);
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

    public function openElection(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->openElection($g));
    }

    public function openMayorVote(Request $request, Game $game): RedirectResponse
    {
        return $this->master($request, $game, fn (Game $g) => $this->engine->openMayorVote($g));
    }

    /** Le maître valide l'élection (et désigne le maire en cas d'égalité). */
    public function closeMayorVote(Request $request, Game $game): RedirectResponse
    {
        $id = $request->filled('player_id') ? $request->integer('player_id') : null;

        return $this->master($request, $game, fn (Game $g) => $this->engine->closeMayorVote($g, $id));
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

    public function timer(Request $request, Game $game): RedirectResponse
    {
        $seconds = $request->integer('seconds');

        return $this->master($request, $game, fn (Game $g) => $this->engine->setTimer($g, $seconds));
    }

    /** Mode Table : le maître a touché un joueur pour lui donner une info (son téléphone peut l'afficher). */
    public function touched(Request $request, Game $game, TableNotices $notices): RedirectResponse
    {
        $key = $request->string('key')->toString();

        return $this->master($request, $game, fn (Game $g) => $notices->markTouched($g, $key));
    }

    /** Arrêter la partie : le maître, ou le créateur d'une partie sans maître humain. */
    public function end(Request $request, Game $game): RedirectResponse
    {
        abort_unless($game->isHost($request->user()), 403, 'Seul le maître du jeu peut faire ça.');

        return $this->back($game, $this->engine->transact($game, fn (Game $g) => $this->engine->endGame($g)), 'Partie terminée.');
    }

    /** Réservé au maître du jeu humain de cette partie (en mode automatique, c'est le site qui pilote). */
    private function master(Request $request, Game $game, Closure $action, ?string $success = null): RedirectResponse
    {
        abort_unless(! $game->auto_master && $game->isMaster($request->user()), 403, 'Seul le maître du jeu peut faire ça.');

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
