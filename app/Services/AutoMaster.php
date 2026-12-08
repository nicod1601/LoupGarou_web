<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GamePlayer;

/**
 * Maître du jeu automatique : il fait avancer la partie à la place d'un maître humain,
 * en appelant le moteur exactement comme le ferait le pupitre du maître.
 *
 * Rien n'est propre à un rôle ici : l'ordre et le contenu des étapes de la nuit viennent de
 * config/loupgarou.php (night_steps), et une étape se termine quand tous les joueurs qui
 * peuvent agir ont joué, ou quand son temps est écoulé. Les durées sont dans loupgarou.auto.
 *
 * Il n'y a pas de tâche de fond : tick() est appelé à chaque rafraîchissement d'un écran
 * (toutes les 3 s) et fait avancer la partie si une échéance est passée.
 */
class AutoMaster
{
    public const DUEL_SYMBOLS = ['pierre', 'feuille', 'ciseaux'];

    /** Ce que chaque symbole bat. */
    private const BEATS = ['pierre' => 'ciseaux', 'ciseaux' => 'feuille', 'feuille' => 'pierre'];

    public function __construct(private GameEngine $engine) {}

    /** Fait avancer la partie si une échéance est passée (ne fait rien pour une partie avec maître humain). */
    public function tick(Game $game): void
    {
        if (! $game->auto_master || ! $game->isOngoing()) {
            return;
        }

        $this->engine->transact($game, function (Game $game): void {
            // Plusieurs transitions peuvent s'enchaîner (ex. personne n'a regardé l'écran depuis un moment),
            // mais chaque nouvelle étape repose une échéance dans le futur : la boucle s'arrête vite.
            for ($i = 0; $i < 20 && $game->isOngoing() && $this->advance($game); $i++) {
                $game->save();
            }
            $game->save();
        });

        $game->refresh();
    }

    /** Un joueur à égalité choisit pierre, feuille ou ciseaux (modifiable jusqu'à la fin de la manche). */
    public function submitDuel(Game $game, GamePlayer $me, string $choice): ?string
    {
        $duel = $this->duel($game);
        if (! $game->auto_master || $game->phase !== GameEngine::PHASE_TIE || $duel === null) {
            return "Il n'y a pas de duel en cours.";
        }
        if (! in_array($me->id, $duel['players'], true)) {
            return 'Tu ne participes pas à ce duel.';
        }
        if (! in_array($choice, self::DUEL_SYMBOLS, true)) {
            return 'Choisis pierre, feuille ou ciseaux.';
        }

        $duel['choices'][$me->id] = $choice;
        $this->setAuto($game, ['duel' => $duel]);
        $game->save();

        return null;
    }

    /**
     * @return array{players: array<int, int>, round: int, choices: array<int, string>}|null
     */
    public function duel(Game $game): ?array
    {
        return $this->engine->get($game, 'auto.duel');
    }

    /**
     * Échéance de la phase ou de l'étape en cours, pour l'afficher.
     *
     * @return array{ends_at: int, seconds: int}|null
     */
    public function deadline(Game $game): ?array
    {
        $auto = $this->engine->get($game, 'auto', []);

        if (($auto['key'] ?? null) !== $this->key($game) || empty($auto['deadline'])) {
            return null;
        }

        return ['ends_at' => $auto['deadline'], 'seconds' => $auto['total']];
    }

    /** Joueurs qui doivent encore jouer l'étape de nuit en cours. */
    public function pendingActors(Game $game): int
    {
        $step = $this->engine->currentStep($game);
        if ($step === null || config("loupgarou.night_steps.$step.kind") === 'info') {
            return 0;
        }

        $actions = $this->engine->actionsOf($game, $step);

        return $this->engine->stepActors($game, $step)
            ->filter(fn (GamePlayer $p) => $this->engine->isActive($game, $step, $p) && ! $actions->has($p->id))
            ->count();
    }

    // ------------------------------------------------------------------
    // La mécanique
    // ------------------------------------------------------------------

    /** Clé de la phase (ou de l'étape de nuit) en cours : quand elle change, on repart avec une nouvelle échéance. */
    private function key(Game $game): string
    {
        return implode(':', array_filter([
            $game->phase,
            $game->day_number,
            $game->phase === GameEngine::PHASE_NIGHT ? $this->engine->get($game, 'step_index', 0) : null,
            $game->phase === GameEngine::PHASE_HUNTER ? $this->engine->pendingHunter($game)?->id : null,
        ], fn ($part) => $part !== null));
    }

    /** Une étape : entrer dans la phase si elle vient de commencer, sinon la terminer si c'est l'heure. */
    private function advance(Game $game): bool
    {
        $now = now()->getTimestamp();

        // Jour 2 : l'élection du maire passe avant le débat.
        if ($this->engine->electionDue($game)) {
            $this->engine->openElection($game);
        }

        if ($this->engine->get($game, 'auto.key') !== $this->key($game)) {
            $this->enter($game, $now);
        }

        if (! $this->isDue($game, $now)) {
            return false;
        }

        $this->proceed($game, $now);

        return true;
    }

    /** Début d'une phase ou d'une étape : on pose son échéance. */
    private function enter(Game $game, int $now): void
    {
        $auto = config('loupgarou.auto');
        $fake = random_int($auto['fake_step'][0], $auto['fake_step'][1]);
        $state = ['key' => $this->key($game), 'earliest' => null, 'voted_at' => null];

        switch ($game->phase) {
            case GameEngine::PHASE_NIGHT:
                // Si personne ne peut agir (rôle mort, étape d'information…), l'étape dure un temps
                // tiré au hasard ; sinon elle attend les joueurs, mais jamais moins que ce temps-là.
                $step = $this->engine->currentStep($game);
                $playable = config("loupgarou.night_steps.$step.kind") !== 'info' && $this->pendingActors($game) > 0;
                $duration = $playable ? max($auto['step_timeout'], $fake) : $fake;
                $state['earliest'] = $now + $fake;
                break;

            case GameEngine::PHASE_DAY:
                $duration = $auto['debate'];
                $this->engine->startTimer($game, $duration);
                break;

            case GameEngine::PHASE_ELECTION:
                $duration = $auto['election'];
                $this->engine->startTimer($game, $duration);
                break;

            case GameEngine::PHASE_MAYOR_VOTE:
                $duration = $auto['mayor_vote'];
                $this->engine->startTimer($game, $duration);
                break;

            case GameEngine::PHASE_VOTE:
                $duration = $auto['vote'];
                $this->engine->startTimer($game, $duration);
                break;

            case GameEngine::PHASE_TIE:
                $duration = $auto['duel'];
                $state['duel'] = ['players' => $this->engine->get($game, 'vote_tie', []), 'round' => 1, 'choices' => []];
                $names = collect($state['duel']['players'])->map(fn (int $id) => $this->engine->label($game, $id))->implode(', ');
                $this->engine->log($game, "Égalité : $names se départagent au pierre-feuille-ciseaux. Le perdant est éliminé.");
                break;

            case GameEngine::PHASE_HUNTER:
                $duration = $auto['hunter'];
                break;

            case GameEngine::PHASE_INTRO:
                $duration = $auto['intro'];
                break;

            default: // crépuscule
                $duration = $auto['dusk'];
        }

        $state['deadline'] = $now + $duration;
        $state['total'] = $duration;
        $this->setAuto($game, $state);
    }

    private function isDue(Game $game, int $now): bool
    {
        $auto = $this->engine->get($game, 'auto');

        if ($now >= $auto['deadline']) {
            return true;
        }

        return match ($game->phase) {
            // Tout le monde a joué : on n'attend que la durée minimale (qui cache les rôles absents).
            GameEngine::PHASE_NIGHT => $now >= $auto['earliest'] && $this->pendingActors($game) === 0,
            GameEngine::PHASE_VOTE => $this->everyoneVoted($game, $now),
            GameEngine::PHASE_MAYOR_VOTE => $this->everyoneVoted($game, $now, 'maire'),
            GameEngine::PHASE_TIE => collect($auto['duel']['players'])->every(fn (int $id) => isset($auto['duel']['choices'][$id])),
            default => false,
        };
    }

    /** Clôture du vote dès que tout le monde a voté (après un court délai pour changer d'avis). */
    private function everyoneVoted(Game $game, int $now, string $step = 'vote'): bool
    {
        $votes = $this->engine->actionsOf($game, $step);
        $all = $game->players
            ->filter(fn (GamePlayer $p) => $this->engine->canVote($p))
            ->every(fn (GamePlayer $p) => $votes->has($p->id));

        if (! $all) {
            $this->setAuto($game, ['voted_at' => null]);

            return false;
        }

        $votedAt = $this->engine->get($game, 'auto.voted_at') ?? $now;
        $this->setAuto($game, ['voted_at' => $votedAt]);

        return $now >= $votedAt + config('loupgarou.auto.vote_grace');
    }

    /** Fin de la phase ou de l'étape : on passe à la suite, comme le maître l'aurait fait. */
    private function proceed(Game $game, int $now): void
    {
        match ($game->phase) {
            GameEngine::PHASE_INTRO, GameEngine::PHASE_DUSK => $this->engine->beginNight($game),
            GameEngine::PHASE_NIGHT => $this->engine->nextStep($game, $this->engine->get($game, 'step_index', 0)),
            GameEngine::PHASE_DAY => $this->engine->openVote($game),
            GameEngine::PHASE_ELECTION => $this->engine->openMayorVote($game),
            GameEngine::PHASE_MAYOR_VOTE => $this->electMayor($game),
            GameEngine::PHASE_VOTE => $this->engine->closeVote($game),
            GameEngine::PHASE_TIE => $this->playDuelRound($game, $now),
            GameEngine::PHASE_HUNTER => $this->engine->skipHunter($game),
            default => null,
        };
    }

    /** Sans maître humain, une égalité à l'élection du maire est tirée au sort. */
    private function electMayor(Game $game): void
    {
        $leaders = $this->engine->mayorLeaders($game);
        if ($leaders->count() > 1) {
            $this->engine->log($game, "Égalité à l'élection : le maire est tiré au sort.");
        }

        $this->engine->closeMayorVote($game, $leaders->isEmpty() ? null : $leaders->random());
    }

    /**
     * Une manche de pierre-feuille-ciseaux entre les ex æquo. Ceux qui gagnent la manche sont sauvés ;
     * on rejoue entre les perdants jusqu'à ce qu'il n'en reste qu'un, qui est éliminé.
     * Si tout le monde a le même signe, ou si les trois signes sortent, on rejoue.
     */
    private function playDuelRound(Game $game, int $now): void
    {
        $duel = $this->duel($game);

        foreach ($duel['players'] as $id) {
            if (! isset($duel['choices'][$id])) {
                $duel['choices'][$id] = self::DUEL_SYMBOLS[array_rand(self::DUEL_SYMBOLS)];
                $this->engine->log($game, "{$this->engine->label($game, $id)} n'a pas choisi à temps : le hasard choisit pour lui.");
            }
        }

        $summary = collect($duel['players'])
            ->map(fn (int $id) => $this->engine->label($game, $id).' : '.$duel['choices'][$id])
            ->implode(', ');
        $this->engine->log($game, "Manche {$duel['round']} : $summary.");

        $symbols = array_values(array_unique(array_intersect_key($duel['choices'], array_flip($duel['players']))));
        $losers = $duel['players'];

        if (count($symbols) === 2) {
            $losing = self::BEATS[$symbols[0]] === $symbols[1] ? $symbols[1] : $symbols[0];
            $losers = array_values(array_filter($duel['players'], fn (int $id) => $duel['choices'][$id] === $losing));
        } else {
            $this->engine->log($game, 'Égalité dans la manche : on rejoue.');
        }

        if (count($losers) === 1) {
            $this->engine->log($game, "{$this->engine->label($game, $losers[0])} perd le duel.");
            $this->setAuto($game, ['duel' => null]);
            $this->engine->resolveTie($game, $losers[0]);

            return;
        }

        $duration = config('loupgarou.auto.duel');
        $this->setAuto($game, [
            'duel' => ['players' => $losers, 'round' => $duel['round'] + 1, 'choices' => []],
            'deadline' => $now + $duration,
            'total' => $duration,
        ]);
    }

    /** @param array<string, mixed> $values */
    private function setAuto(Game $game, array $values): void
    {
        $this->engine->set($game, 'auto', array_merge($this->engine->get($game, 'auto', []), $values));
    }
}
