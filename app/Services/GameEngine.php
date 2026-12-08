<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameAction;
use App\Models\GameEvent;
use App\Models\GamePlayer;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Règles du jeu. Le maître du jeu fait avancer la partie (nuit, étapes, vote…),
 * les joueurs ne font que des choix quand c'est leur tour.
 *
 * Toutes les méthodes qui modifient la partie doivent être appelées dans
 * {@see self::transact()} : la partie est alors verrouillée et rechargée.
 * Elles renvoient un message d'erreur (?string), null si tout s'est bien passé.
 */
class GameEngine
{
    public const PHASE_INTRO = 'intro';   // rôles distribués, le village est encore éveillé

    public const PHASE_NIGHT = 'night';

    public const PHASE_DAY = 'day';

    public const PHASE_ELECTION = 'election'; // à partir du jour 2 : qui se présente à la mairie ?

    public const PHASE_MAYOR_VOTE = 'mayor';  // le village élit son maire parmi les candidats

    public const PHASE_VOTE = 'vote';

    public const PHASE_TIE = 'tie';       // égalité au vote : le maître tranche

    public const PHASE_HUNTER = 'hunter'; // le chasseur mort tire une dernière balle

    public const PHASE_DUSK = 'dusk';     // fin du jour, avant la nuit suivante

    public const PHASE_ENDED = 'ended';

    // ------------------------------------------------------------------
    // Transaction
    // ------------------------------------------------------------------

    public function transact(Game $game, Closure $callback): mixed
    {
        return DB::transaction(function () use ($game, $callback) {
            $locked = Game::lockForUpdate()->findOrFail($game->id);
            $locked->load(['players.user', 'roles']);

            return $callback($locked);
        });
    }

    // ------------------------------------------------------------------
    // Cycle de vie : lancement, nuit, étapes, jour, vote
    // ------------------------------------------------------------------

    /** Appelé juste après la distribution des rôles. */
    public function begin(Game $game): void
    {
        $game->state = [
            'witch' => ['life' => true, 'death' => true],
            'infect_used' => false,
            'protected' => null,
            'lovers' => [],
            'wild_model' => null,
            'pending_hunters' => [],
            'powers_lost' => false,
            'wolf_died' => false,
            'fox_lost' => false,
            'mayor' => null,
            'mayor_done' => false,
            'mayor_candidates' => [],
            // Comédien : les cartes posées au départ, et celles qu'il n'a pas encore jouées.
            'comedian_deck' => $deck = $this->drawComedianCards($game),
            'comedian_cards' => $deck,
            'comedian_role' => null,
            'steps' => [],
            'step_index' => 0,
        ];
        $game->phase = self::PHASE_INTRO;
        $game->day_number = 0;
        $game->save();

        $this->log($game, 'Les rôles sont distribués. Consultez votre carte, puis attendez la tombée de la nuit.');
    }

    /**
     * Les trois cartes du comédien : le choix du maître du jeu d'abord, complété au hasard.
     * Un rôle déjà distribué à quelqu'un n'est jamais proposé.
     *
     * @return array<int, string>
     */
    private function drawComedianCards(Game $game): array
    {
        $roles = $game->roles()->pluck('role');
        if (! $roles->contains('comedien')) {
            return [];
        }

        $available = collect(config('loupgarou.comedian_cards'))->diff($roles);
        $chosen = collect($game->comedian_cards ?? [])->intersect($available)->unique();

        return $chosen->concat($available->diff($chosen)->shuffle())->take(3)->values()->all();
    }

    public function beginNight(Game $game): ?string
    {
        if (! in_array($game->phase, [self::PHASE_INTRO, self::PHASE_DUSK], true)) {
            return 'On ne peut pas faire tomber la nuit maintenant.';
        }

        $game->day_number++;
        $this->set($game, [
            'victim' => null, 'victim2' => null, 'victim3' => null,
            'infected' => null, 'healed' => null, 'poisoned' => null,
            'forced_victim' => null, 'raven_target' => null, 'comedian_role' => null,
        ]);
        $steps = $this->buildSteps($game);
        $this->set($game, ['steps' => $steps, 'step_index' => 0]);
        $game->phase = self::PHASE_NIGHT;

        $this->log($game, "🌙 Nuit {$game->day_number} : le village s'endort.");
        $this->log($game, "Nuit {$game->day_number} : ".count($steps).' étape(s) à jouer.', GameEvent::MASTER);

        // On saute les étapes qui n'ont aucun sens (ex. amoureux sans Cupidon actif, rôle mort).
        $index = $this->firstUsefulStep($game, 0);
        if ($index === null) {
            $this->resolveNight($game);
        } else {
            $this->set($game, 'step_index', $index);
        }

        $game->save();

        return null;
    }

    /** Termine l'étape en cours (les choix déjà faits sont appliqués) et réveille le rôle suivant. */
    public function nextStep(Game $game, ?int $expectedIndex = null): ?string
    {
        if ($game->phase !== self::PHASE_NIGHT) {
            return "Ce n'est pas la nuit.";
        }

        // Évite de sauter deux étapes si le maître double-clique ou si deux écrans sont ouverts.
        if ($expectedIndex !== null && $expectedIndex !== $this->get($game, 'step_index', 0)) {
            return 'Cette étape est déjà passée.';
        }

        $step = $this->currentStep($game);
        if ($step === null) {
            return 'Aucune étape en cours.';
        }

        $this->finishStep($game, $step);

        $index = $this->firstUsefulStep($game, $this->get($game, 'step_index', 0) + 1);
        if ($index === null) {
            $this->resolveNight($game);
        } else {
            $this->set($game, 'step_index', $index);
        }

        $game->save();

        return null;
    }

    /** Le maître impose la victime des loups (par exemple en cas d'égalité). */
    public function forceVictim(Game $game, ?int $playerId): ?string
    {
        if ($game->phase !== self::PHASE_NIGHT || $this->currentStep($game) !== 'loups') {
            return "Ce n'est pas le moment de désigner la victime des loups.";
        }

        if ($playerId !== null) {
            $target = $game->players->firstWhere('id', $playerId);
            if (! $target || ! $target->is_alive) {
                return 'Victime invalide.';
            }
        }

        $this->set($game, 'forced_victim', $playerId);
        $game->save();

        return null;
    }

    public function openVote(Game $game): ?string
    {
        if ($game->phase !== self::PHASE_DAY) {
            return "Le vote s'ouvre après la discussion du jour.";
        }

        if ($this->electionDue($game)) {
            return "Il faut d'abord élire le maire.";
        }

        $game->phase = self::PHASE_VOTE;
        $this->log($game, '🗳️ Le vote du village est ouvert : désignez qui doit être éliminé.');
        $game->save();

        return null;
    }

    /** L'élection du maire a lieu une fois par partie, au jour 2, avant le vote d'élimination. */
    public function electionDue(Game $game): bool
    {
        return $game->phase === self::PHASE_DAY && $game->day_number >= 2 && ! $this->get($game, 'mayor_done', false);
    }

    public function openElection(Game $game): ?string
    {
        if (! $this->electionDue($game)) {
            return "Ce n'est pas le moment d'élire le maire.";
        }

        $this->set($game, 'mayor_candidates', []);
        $game->phase = self::PHASE_ELECTION;
        $this->log($game, '🎖️ Élection du maire : qui se présente ?');
        $game->save();

        return null;
    }

    /** Les candidatures sont closes : le village vote. Sans candidat, la partie continue sans maire. */
    public function openMayorVote(Game $game): ?string
    {
        if ($game->phase !== self::PHASE_ELECTION) {
            return "Il n'y a pas de candidatures à clore.";
        }

        $candidates = $this->candidates($game);
        if ($candidates->isEmpty()) {
            $this->endElection($game, null, "Personne ne se présente : le village n'aura pas de maire.");
        } else {
            $names = $candidates->map(fn (GamePlayer $p) => $this->label($game, $p->id))->implode(', ');
            $game->phase = self::PHASE_MAYOR_VOTE;
            $this->log($game, "🗳️ Candidats à la mairie : $names. Votez pour votre maire.");
        }

        $game->save();

        return null;
    }

    /**
     * Le maître valide l'élection. Sans choix, le candidat en tête est élu ;
     * en cas d'égalité (ou sans aucun vote), le maître désigne l'un des candidats en tête.
     */
    public function closeMayorVote(Game $game, ?int $playerId = null): ?string
    {
        if ($game->phase !== self::PHASE_MAYOR_VOTE) {
            return "Le vote pour le maire n'est pas ouvert.";
        }

        $leaders = $this->mayorLeaders($game);
        if ($leaders->isEmpty()) {
            $this->endElection($game, null, "Il n'y a plus de candidat : le village n'aura pas de maire.");
            $game->save();

            return null;
        }

        if ($playerId === null && $leaders->count() > 1) {
            return 'Égalité : désigne le maire parmi les candidats en tête.';
        }
        $playerId ??= $leaders->first();
        if (! $leaders->contains($playerId)) {
            return "Ce joueur n'est pas en tête de l'élection.";
        }

        $tally = $this->mayorTally($game);
        if ($tally->isNotEmpty()) {
            $summary = $tally->map(fn (int $votes, int $id) => $this->label($game, $id)." ($votes)")->implode(', ');
            $this->log($game, "Résultat de l'élection : $summary.");
        }
        $this->endElection($game, $playerId, "🎖️ {$this->label($game, $playerId)} est élu maire : sa voix compte double au vote du village.");
        $game->save();

        return null;
    }

    private function endElection(Game $game, ?int $mayorId, string $announcement): void
    {
        $this->set($game, ['mayor' => $mayorId, 'mayor_done' => true, 'mayor_candidates' => []]);
        $game->phase = self::PHASE_DAY;
        $this->log($game, $announcement);
    }

    /** Le maire, tant qu'il est en vie. */
    public function mayor(Game $game): ?GamePlayer
    {
        $mayor = $game->players->firstWhere('id', $this->get($game, 'mayor'));

        return $mayor?->is_alive ? $mayor : null;
    }

    /** @return Collection<int, GamePlayer> les candidats encore en vie */
    public function candidates(Game $game): Collection
    {
        $ids = $this->get($game, 'mayor_candidates', []);

        return $game->players->filter(fn (GamePlayer $p) => $p->is_alive && in_array($p->id, $ids, true))->values();
    }

    /** @return Collection<int, int> candidat => voix, du plus voté au moins voté */
    public function mayorTally(Game $game): Collection
    {
        $voters = $game->players->filter(fn (GamePlayer $p) => $this->canVote($p))->pluck('id');
        $candidates = $this->candidates($game)->pluck('id');

        return $this->actionsOf($game, 'maire')
            ->filter(fn (GameAction $a) => $voters->contains($a->game_player_id) && $candidates->contains($a->target_id))
            ->countBy('target_id')
            ->sortDesc();
    }

    /** @return Collection<int, int> les candidats en tête (tous si personne n'a voté) */
    public function mayorLeaders(Game $game): Collection
    {
        $tally = $this->mayorTally($game);
        if ($tally->isEmpty()) {
            return $this->candidates($game)->pluck('id');
        }

        $top = $tally->max();

        return $tally->filter(fn (int $votes) => $votes === $top)->keys();
    }

    public function closeVote(Game $game): ?string
    {
        if ($game->phase !== self::PHASE_VOTE) {
            return "Le vote n'est pas ouvert.";
        }

        $tally = $this->voteTally($game);
        $this->set($game, 'raven_target', null);

        if ($tally->isEmpty()) {
            $this->log($game, "Personne n'a voté : personne n'est éliminé.");
            $game->phase = self::PHASE_DUSK;
            $game->save();

            return null;
        }

        $summary = $tally->map(fn (int $votes, int $id) => $this->label($game, $id)." ($votes)")->implode(', ');
        $this->log($game, "Résultat du vote : $summary.");

        $top = $tally->max();
        $tied = $tally->filter(fn (int $v) => $v === $top)->keys()->values();

        if ($tied->count() === 1) {
            $this->lynch($game, $tied->first());
        } else {
            $scapegoat = $this->get($game, 'powers_lost', false)
                ? null
                : $game->players->first(fn (GamePlayer $p) => $p->is_alive && $p->role === 'bouc_emissaire');
            if ($scapegoat) {
                $this->log($game, "Égalité : le bouc émissaire {$this->label($game, $scapegoat->id)} est désigné.");
                $this->kill($game, $scapegoat, 'vote');
                $this->afterDeaths($game, self::PHASE_DUSK);
            } else {
                $this->set($game, 'vote_tie', $tied->all());
                $game->phase = self::PHASE_TIE;
                $this->log($game, 'Égalité parfaite : le maître du jeu tranche.');
            }
        }

        $game->save();

        return null;
    }

    /** Égalité au vote : le maître choisit qui est éliminé (ou personne). */
    public function resolveTie(Game $game, ?int $playerId): ?string
    {
        if ($game->phase !== self::PHASE_TIE) {
            return "Il n'y a pas d'égalité à trancher.";
        }

        $tied = $this->get($game, 'vote_tie', []);
        if ($playerId !== null && ! in_array($playerId, $tied, true)) {
            return 'Ce joueur ne fait pas partie des ex æquo.';
        }

        $this->set($game, 'vote_tie', []);

        if ($playerId === null) {
            $this->log($game, "Le maître du jeu décide qu'il n'y a pas d'élimination.");
            $game->phase = self::PHASE_DUSK;
        } else {
            $this->lynch($game, $playerId);
        }

        $game->save();

        return null;
    }

    /** Le chasseur ne tire pas (ou ne répond plus) : on continue. */
    public function skipHunter(Game $game): ?string
    {
        if ($game->phase !== self::PHASE_HUNTER) {
            return 'Aucun chasseur ne doit tirer.';
        }

        $pending = $this->get($game, 'pending_hunters', []);
        array_shift($pending);
        $this->set($game, 'pending_hunters', $pending);
        $this->log($game, 'Le chasseur renonce à tirer.');
        $this->afterDeaths($game, $this->get($game, 'return_to', self::PHASE_DAY));
        $game->save();

        return null;
    }

    /** Élimination manuelle (rôles que le site ne gère pas : chevalier, servante…). */
    public function eliminate(Game $game, int $playerId): ?string
    {
        $player = $game->players->firstWhere('id', $playerId);
        if (! $game->isOngoing() || ! $player || ! $player->is_alive) {
            return 'Joueur introuvable ou déjà éliminé.';
        }

        $this->log($game, "Le maître du jeu élimine {$this->label($game, $player->id)}.", GameEvent::MASTER);
        $this->kill($game, $player, 'maitre');
        $this->afterDeaths($game, $game->phase === self::PHASE_HUNTER ? $this->get($game, 'return_to', self::PHASE_DAY) : $game->phase);
        $game->save();

        return null;
    }

    public function revive(Game $game, int $playerId): ?string
    {
        $player = $game->players->firstWhere('id', $playerId);
        if (! $game->isOngoing() || ! $player || $player->is_alive) {
            return 'Joueur introuvable ou déjà en vie.';
        }

        $player->is_alive = true;
        $player->save();

        // Un chasseur ressuscité avant d'avoir tiré ne tire plus.
        $pending = $this->get($game, 'pending_hunters', []);
        if (in_array($player->id, $pending, true)) {
            $this->set($game, 'pending_hunters', array_values(array_diff($pending, [$player->id])));
            if ($game->phase === self::PHASE_HUNTER && ! $this->pendingHunter($game)) {
                $this->afterDeaths($game, $this->get($game, 'return_to', self::PHASE_DAY));
            }
        }

        $this->log($game, "Le maître du jeu ressuscite {$this->label($game, $player->id)}.", GameEvent::MASTER);
        $this->log($game, "✨ {$this->label($game, $player->id)} revient dans la partie.");
        $game->save();

        return null;
    }

    public function endGame(Game $game, ?string $winner = 'maitre'): ?string
    {
        if (! $game->isOngoing()) {
            return 'La partie est déjà terminée.';
        }

        $this->finish($game, $winner ?? 'maitre');
        $game->save();

        return null;
    }

    /** Lance le minuteur du débat ou du vote, affiché sur tous les écrans (0 seconde l'arrête). */
    public function setTimer(Game $game, int $seconds): ?string
    {
        if (! $game->isOngoing() || ! in_array($game->phase, [self::PHASE_DAY, self::PHASE_VOTE], true)) {
            return 'Le minuteur sert pendant le débat et le vote.';
        }
        if ($seconds !== 0 && ! in_array($seconds, config('loupgarou.timers'), true)) {
            return 'Durée invalide.';
        }

        $this->startTimer($game, $seconds);
        $game->save();

        return null;
    }

    /** Pose (ou retire, avec 0) le minuteur de la phase en cours, sans vérifier la durée. */
    public function startTimer(Game $game, int $seconds): void
    {
        $this->set($game, 'timer', $seconds === 0 ? null : [
            'phase' => $game->phase,
            'day' => (int) $game->day_number,
            'seconds' => $seconds,
            'ends_at' => now()->addSeconds($seconds)->getTimestamp(),
        ]);
    }

    /**
     * Le minuteur de la phase en cours (il disparaît tout seul quand la phase change).
     *
     * @return array{phase: string, day: int, seconds: int, ends_at: int}|null
     */
    public function timer(Game $game): ?array
    {
        $timer = $this->get($game, 'timer');

        if (! $timer || ! $game->isOngoing() || $timer['phase'] !== $game->phase || $timer['day'] !== (int) $game->day_number) {
            return null;
        }

        return $timer;
    }

    // ------------------------------------------------------------------
    // Choix des joueurs
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $input */
    public function submit(Game $game, GamePlayer $me, array $input): ?string
    {
        if (! $game->isOngoing()) {
            return "La partie n'est pas en cours.";
        }

        $error = match ($game->phase) {
            self::PHASE_NIGHT => $this->submitNight($game, $me, $input),
            self::PHASE_ELECTION => $this->submitCandidacy($game, $me, $input),
            self::PHASE_MAYOR_VOTE => $this->submitMayorVote($game, $me, $input),
            self::PHASE_VOTE => $this->submitVote($game, $me, $input),
            self::PHASE_HUNTER => $this->submitHunter($game, $me, $input),
            default => "Ce n'est pas le moment de jouer.",
        };

        if ($error === null) {
            $game->save();
        }

        return $error;
    }

    private function submitNight(Game $game, GamePlayer $me, array $in): ?string
    {
        $step = $this->currentStep($game);
        if ($step === null || ! $this->isActive($game, $step, $me)) {
            return "Ce n'est pas ton tour de jouer.";
        }

        $kind = config("loupgarou.night_steps.$step.kind");
        $attributes = ['target_id' => null, 'target2_id' => null, 'data' => null];

        // Étape facultative (corbeau, loup blanc…) : le joueur peut choisir de ne rien faire.
        if (! empty($in['pass']) && config("loupgarou.night_steps.$step.optional", false)) {
            $this->saveAction($game, $me, $step, $attributes);

            return null;
        }

        switch ($kind) {
            case 'pick_one':
            case 'wolves':
                $target = $this->options($game, $step, $me)->firstWhere('id', (int) ($in['target'] ?? 0));
                if (! $target) {
                    return 'Choix invalide.';
                }
                if (in_array($step, ['loups', 'grand_mechant_loup', 'loup_blanc'], true) && $target->id === $this->partnerOf($game, $me)) {
                    return 'Tu ne peux pas choisir ce joueur.';
                }
                $attributes['target_id'] = $target->id;
                if ($step === 'voyante') {
                    $attributes['data'] = ['role' => $target->role];
                }
                break;

            case 'pick_two':
            case 'pick_three':
                $options = $this->options($game, $step, $me);
                $ids = collect((array) ($in['targets'] ?? []))->map(fn ($id) => (int) $id)->unique()->values();
                $needed = min($this->picksFor($kind), $options->count());
                if ($ids->count() !== $needed || $ids->diff($options->pluck('id'))->isNotEmpty()) {
                    return "Choisis exactement $needed joueur(s).";
                }
                $attributes['target_id'] = $ids[0];
                $attributes['target2_id'] = $ids[1] ?? null;
                if ($step === 'renard') {
                    $attributes['data'] = ['targets' => $ids->all(), 'wolf' => $this->foxSniff($game, $ids->all())];
                }
                break;

            case 'role_card':
                $card = $in['card'] ?? null;
                if (! in_array($card, $this->get($game, 'comedian_cards', []), true)) {
                    return "Cette carte n'est pas disponible.";
                }
                $attributes['data'] = ['card' => $card];
                break;

            case 'camp':
                if (! in_array($in['camp'] ?? null, ['village', 'loups'], true)) {
                    return 'Choisis le village ou les loups.';
                }
                $attributes['data'] = ['camp' => $in['camp']];
                break;

            case 'infect':
                $attributes['data'] = ['infect' => ($in['infect'] ?? '0') === '1'];
                break;

            case 'witch':
                $victims = $this->victims($game)->pluck('id');
                $state = $this->get($game, 'witch');
                $heal = isset($in['heal']) && $in['heal'] !== '' ? (int) $in['heal'] : null;
                $poison = isset($in['poison']) && $in['poison'] !== '' ? (int) $in['poison'] : null;

                if ($heal !== null && (! $state['life'] || ! $victims->contains($heal))) {
                    return 'Tu ne peux pas sauver ce joueur.';
                }
                if ($poison !== null) {
                    $victim = $game->players->firstWhere('id', $poison);
                    if (! $state['death'] || ! $victim || ! $victim->is_alive) {
                        return 'Tu ne peux pas empoisonner ce joueur.';
                    }
                    if ($victim->id === $this->partnerOf($game, $me)) {
                        return 'Tu ne peux pas choisir ce joueur.';
                    }
                }
                $attributes['data'] = ['heal' => $heal, 'poison' => $poison];
                break;

            default:
                return 'Rien à décider pour cette étape.';
        }

        $this->saveAction($game, $me, $step, $attributes);

        return null;
    }

    private function submitVote(Game $game, GamePlayer $me, array $in): ?string
    {
        if (! $this->canVote($me)) {
            return 'Tu ne peux pas voter.';
        }

        $target = $game->players->firstWhere('id', (int) ($in['target'] ?? 0));
        if (! $target || ! $target->is_alive || $target->id === $me->id) {
            return 'Vote invalide.';
        }
        // Le couple passe avant le camp : on ne vote jamais contre son amoureux.
        // Message volontairement neutre (comme pour les attaques) : l'écran peut être vu par les voisins.
        if ($target->id === $this->partnerOf($game, $me)) {
            return 'Tu ne peux pas choisir ce joueur.';
        }

        $this->saveAction($game, $me, 'vote', ['target_id' => $target->id, 'target2_id' => null, 'data' => null]);

        return null;
    }

    /** Se présenter à la mairie, ou retirer sa candidature. */
    private function submitCandidacy(Game $game, GamePlayer $me, array $in): ?string
    {
        if (! $me->is_alive) {
            return 'Tu ne peux pas te présenter.';
        }
        if (! in_array($in['candidate'] ?? null, ['0', '1'], true)) {
            return 'Choix invalide.';
        }

        $others = array_values(array_diff($this->get($game, 'mayor_candidates', []), [$me->id]));
        $this->set($game, 'mayor_candidates', $in['candidate'] === '1' ? [...$others, $me->id] : $others);

        return null;
    }

    private function submitMayorVote(Game $game, GamePlayer $me, array $in): ?string
    {
        if (! $this->canVote($me)) {
            return 'Tu ne peux pas voter.';
        }

        // On peut voter pour soi-même quand on est candidat.
        $target = $this->candidates($game)->firstWhere('id', (int) ($in['target'] ?? 0));
        if (! $target) {
            return 'Ce joueur ne se présente pas.';
        }

        $this->saveAction($game, $me, 'maire', ['target_id' => $target->id, 'target2_id' => null, 'data' => null]);

        return null;
    }

    private function submitHunter(Game $game, GamePlayer $me, array $in): ?string
    {
        $hunterId = $this->pendingHunter($game)?->id;
        if ($hunterId === null || $hunterId !== $me->id) {
            return "Ce n'est pas à toi de tirer.";
        }

        $target = $game->players->firstWhere('id', (int) ($in['target'] ?? 0));
        if (! $target || ! $target->is_alive || $target->id === $me->id) {
            return 'Cible invalide.';
        }

        $pending = $this->get($game, 'pending_hunters', []);
        array_shift($pending);
        $this->set($game, 'pending_hunters', $pending);

        $this->log($game, "🏹 Le chasseur tire sur {$this->label($game, $target->id)} !");
        $this->kill($game, $target, 'chasseur');
        $this->afterDeaths($game, $this->get($game, 'return_to', self::PHASE_DAY));

        return null;
    }

    private function saveAction(Game $game, GamePlayer $actor, string $step, array $attributes): void
    {
        GameAction::updateOrCreate(
            ['game_id' => $game->id, 'game_player_id' => $actor->id, 'night' => $game->day_number, 'step' => $step],
            $attributes,
        );
    }

    // ------------------------------------------------------------------
    // Étapes de la nuit
    // ------------------------------------------------------------------

    /** @return array<int, string> */
    private function buildSteps(Game $game): array
    {
        $present = $game->roles->pluck('count', 'role');
        // Les rôles des cartes du comédien sont appelés chaque nuit, qu'il les joue ou non.
        $borrowable = $this->get($game, 'comedian_deck', []);
        $steps = [];

        foreach (config('loupgarou.night_steps') as $key => $def) {
            if ($def['when'] === 'first' && (int) $game->day_number !== 1) {
                continue;
            }
            if ($def['when'] === 'even' && $game->day_number % 2 !== 0) {
                continue;
            }

            $needs = $def['requires'] ?? ($def['actors'] === 'wolves' ? null : $def['actors']);
            if ($needs !== null && ! $present->has($needs) && ! in_array($needs, $borrowable, true)) {
                continue;
            }
            // Un rôle mort n'est plus appelé. Les amoureux sont désignés pendant la nuit :
            // leur étape est vérifiée au moment d'y arriver (voir firstUsefulStep).
            if ($def['actors'] !== 'lovers' && ! $this->hasLivingActor($game, $key)) {
                continue;
            }

            $steps[] = $key;
        }

        return $steps;
    }

    private function firstUsefulStep(Game $game, int $from): ?int
    {
        $steps = $this->get($game, 'steps', []);

        for ($i = $from; $i < count($steps); $i++) {
            // Les amoureux ne se réveillent que si Cupidon en a désigné, et un rôle mort
            // entre-temps (éliminé par le maître du jeu pendant la nuit) n'est pas appelé.
            if (! $this->hasLivingActor($game, $steps[$i])) {
                continue;
            }

            return $i;
        }

        return null;
    }

    /** Reste-t-il quelqu'un de vivant à réveiller pour cette étape ? */
    private function hasLivingActor(Game $game, string $step): bool
    {
        $actors = config("loupgarou.night_steps.$step.actors");

        if ($this->stepActors($game, $step)->contains(fn (GamePlayer $p) => $p->is_alive)) {
            return true;
        }

        // Une carte du comédien est appelée tant qu'il vit, qu'il la joue ou non.
        return in_array($actors, $this->get($game, 'comedian_deck', []), true)
            && $game->players->contains(fn (GamePlayer $p) => $p->is_alive && $p->role === 'comedien');
    }

    public function currentStep(Game $game): ?string
    {
        if ($game->phase !== self::PHASE_NIGHT) {
            return null;
        }

        return $this->get($game, 'steps', [])[$this->get($game, 'step_index', 0)] ?? null;
    }

    /** Étape suivante (pour annoncer au maître ce qui vient après). */
    public function upcomingStep(Game $game): ?string
    {
        $index = $this->firstUsefulStep($game, $this->get($game, 'step_index', 0) + 1);

        return $index === null ? null : $this->get($game, 'steps')[$index];
    }

    /** Joueurs concernés par une étape, vivants ou non (l'un des deux amoureux peut être mort, par exemple). */
    public function stepActors(Game $game, string $step): Collection
    {
        $actors = config("loupgarou.night_steps.$step.actors");

        return match ($actors) {
            'wolves' => $game->players->filter(fn (GamePlayer $p) => $p->is_alive && $this->isWolf($p))->values(),
            'lovers' => $game->players->whereIn('id', $this->get($game, 'lovers', []))->values(),
            default => $game->players
                ->filter(fn (GamePlayer $p) => $p->role === $actors
                    || ($p->role === 'comedien' && $this->get($game, 'comedian_role') === $actors))
                ->values(),
        };
    }

    /** Nombre de joueurs à désigner pour ce type d'étape. */
    public function picksFor(string $kind): int
    {
        return match ($kind) {
            'pick_two' => 2,
            'pick_three' => 3,
            default => 1,
        };
    }

    /** Identifiant de l'amoureux de ce joueur, ou null s'il n'est pas en couple. */
    public function partnerOf(Game $game, GamePlayer $player): ?int
    {
        $lovers = $this->get($game, 'lovers', []);

        return in_array($player->id, $lovers, true)
            ? collect($lovers)->first(fn (int $id) => $id !== $player->id)
            : null;
    }

    /** Les deux amoureux sont-ils de camps différents (village et loups, par exemple) ? */
    private function isMixedCouple(Game $game): bool
    {
        $couple = $game->players->whereIn('id', $this->get($game, 'lovers', []))->values();

        return $couple->count() === 2 && $this->campOf($couple[0]) !== $this->campOf($couple[1]);
    }

    /** Joueurs qui doivent encore faire un choix à cette étape. */
    public function isActive(Game $game, string $step, GamePlayer $p): bool
    {
        return $this->stepActors($game, $step)->contains('id', $p->id) && $this->canAct($game, $step, $p);
    }

    private function canAct(Game $game, string $step, GamePlayer $p): bool
    {
        if (! $p->is_alive) {
            return false;
        }

        $def = config("loupgarou.night_steps.$step");
        if (($def['power'] ?? false) && $this->get($game, 'powers_lost', false)) {
            return false;
        }

        return match ($step) {
            'enfant_sauvage' => $this->get($game, 'wild_model') === null && $this->options($game, $step, $p)->isNotEmpty(),
            'chien_loup' => $p->flag('camp') === null,
            'cupidon' => empty($this->get($game, 'lovers', [])),
            'amoureux', 'freres', 'soeurs' => false,
            'comedien' => ! empty($this->get($game, 'comedian_cards', [])),
            'renard' => ! $this->get($game, 'fox_lost', false),
            'grand_mechant_loup' => ! $this->get($game, 'wolf_died', false) && $this->get($game, 'victim') !== null,
            'infect_pere_des_loups' => ! $this->get($game, 'infect_used', false) && $this->get($game, 'victim') !== null,
            'loup_blanc', 'joueur_de_flute' => $this->options($game, $step, $p)->isNotEmpty(),
            'sorciere' => $this->get($game, 'witch.death', false) || ($this->get($game, 'witch.life', false) && $this->victims($game)->isNotEmpty()),
            default => true,
        };
    }

    /** Cibles possibles pour une étape de type « choisir un joueur ». */
    public function options(Game $game, string $step, GamePlayer $actor): Collection
    {
        $alive = $game->players->filter(fn (GamePlayer $p) => $p->is_alive);

        $filtered = match ($step) {
            'cupidon' => $alive,
            'salvateur' => $alive->reject(fn (GamePlayer $p) => $p->id === $this->get($game, 'protected')),
            // Les loups peuvent voter pour n'importe quel joueur vivant, y compris l'un des leurs ou eux-mêmes.
            'loups' => $alive,
            'grand_mechant_loup' => $alive->reject(fn (GamePlayer $p) => $this->isWolf($p) || $p->id === $this->get($game, 'victim')),
            'loup_blanc' => $alive->filter(fn (GamePlayer $p) => $this->isWolf($p) && $p->id !== $actor->id),
            'joueur_de_flute' => $alive->reject(fn (GamePlayer $p) => $p->id === $actor->id || $p->flag('charmed')),
            default => $alive->reject(fn (GamePlayer $p) => $p->id === $actor->id),
        };

        return $filtered->values();
    }

    /** Joueurs attaqués cette nuit et pas encore sauvés (ce que voit la sorcière). */
    public function victims(Game $game): Collection
    {
        $ids = collect([$this->get($game, 'victim'), $this->get($game, 'victim2')])
            ->filter()
            ->reject(fn ($id) => $id === $this->get($game, 'infected'));

        return $game->players->whereIn('id', $ids)->values();
    }

    /** @return Collection<int, GameAction> indexées par joueur */
    public function actionsOf(Game $game, string $step, ?int $night = null): Collection
    {
        return GameAction::where('game_id', $game->id)
            ->where('night', $night ?? $game->day_number)
            ->where('step', $step)
            ->get()
            ->keyBy('game_player_id');
    }

    /** @return Collection<int, int> victime => nombre de voix des loups */
    public function wolfTally(Game $game): Collection
    {
        $wolves = $game->players->filter(fn (GamePlayer $p) => $p->is_alive && $this->isWolf($p))->pluck('id');

        return $this->actionsOf($game, 'loups')
            ->filter(fn (GameAction $a) => $wolves->contains($a->game_player_id) && $a->target_id)
            ->countBy('target_id')
            ->sortDesc();
    }

    private function finishStep(Game $game, string $step): void
    {
        $actions = $this->actionsOf($game, $step);

        switch ($step) {
            case 'comedien':
                if ($card = $actions->first()?->data['card'] ?? null) {
                    $this->set($game, [
                        'comedian_role' => $card,
                        'comedian_cards' => array_values(array_diff($this->get($game, 'comedian_cards', []), [$card])),
                    ]);
                    // La carte de la sorcière arrive avec ses deux potions.
                    if ($card === 'sorciere') {
                        $this->set($game, 'witch', ['life' => true, 'death' => true]);
                    }
                    $this->log($game, 'Le comédien joue cette nuit : '.config("loupgarou.roles.$card.label").'.', GameEvent::MASTER);
                }
                break;

            case 'enfant_sauvage':
                if ($id = $actions->first()?->target_id) {
                    $this->set($game, 'wild_model', $id);
                    $this->log($game, "L'enfant sauvage a choisi {$this->label($game, $id)} comme modèle.", GameEvent::MASTER);
                }
                break;

            case 'chien_loup':
                foreach ($actions as $action) {
                    $camp = $action->data['camp'] ?? null;
                    $dog = $game->players->firstWhere('id', $action->game_player_id);
                    if ($dog && $camp) {
                        $dog->setFlag('camp', $camp);
                        $dog->setFlag('wolf', $camp === 'loups');
                        $dog->save();
                        $this->log($game, "Le chien-loup rejoint : $camp.", GameEvent::MASTER);
                    }
                }
                break;

            case 'cupidon':
                $action = $actions->first();
                if ($action && $action->target_id && $action->target2_id) {
                    $this->set($game, 'lovers', [$action->target_id, $action->target2_id]);
                    $this->log($game, "Amoureux : {$this->label($game, $action->target_id)} et {$this->label($game, $action->target2_id)}.", GameEvent::MASTER);
                }
                break;

            case 'salvateur':
                $id = $actions->first()?->target_id;
                $this->set($game, 'protected', $id);
                if ($id) {
                    $this->log($game, "Le salvateur protège {$this->label($game, $id)}.", GameEvent::MASTER);
                }
                break;

            case 'renard':
                if ($actions->first() && ! ($actions->first()->data['wolf'] ?? true)) {
                    $this->set($game, 'fox_lost', true);
                    $this->log($game, 'Aucun loup parmi les joueurs flairés : le renard perd son pouvoir.', GameEvent::MASTER);
                }
                break;

            case 'loups':
                $this->finishWolves($game);
                break;

            case 'grand_mechant_loup':
                if ($id = $actions->first()?->target_id) {
                    $this->set($game, 'victim2', $id);
                    $this->log($game, "Seconde victime : {$this->label($game, $id)}.", GameEvent::MASTER);
                }
                break;

            case 'infect_pere_des_loups':
                if ($actions->first()?->data['infect'] ?? false) {
                    $victim = $game->players->firstWhere('id', $this->get($game, 'victim'));
                    if ($victim && $victim->is_alive) {
                        $victim->setFlag('wolf', true);
                        $victim->setFlag('infected', true);
                        $victim->save();
                        $this->set($game, ['infected' => $victim->id, 'infect_used' => true]);
                        $this->log($game, "{$this->label($game, $victim->id)} est infecté : il devient loup-garou.", GameEvent::MASTER);
                    }
                }
                break;

            case 'loup_blanc':
                if ($id = $actions->first()?->target_id) {
                    $this->set($game, 'victim3', $id);
                    $this->log($game, "Le loup blanc dévore {$this->label($game, $id)}.", GameEvent::MASTER);
                }
                break;

            case 'sorciere':
                $data = $actions->first()?->data ?? [];
                $witch = $this->get($game, 'witch');
                if (! empty($data['heal']) && $witch['life']) {
                    $this->set($game, 'healed', $data['heal']);
                    $witch['life'] = false;
                    $this->log($game, "La sorcière sauve {$this->label($game, $data['heal'])}.", GameEvent::MASTER);
                }
                if (! empty($data['poison']) && $witch['death']) {
                    $this->set($game, 'poisoned', $data['poison']);
                    $witch['death'] = false;
                    $this->log($game, "La sorcière empoisonne {$this->label($game, $data['poison'])}.", GameEvent::MASTER);
                }
                $this->set($game, 'witch', $witch);
                break;

            case 'corbeau':
                if ($id = $actions->first()?->target_id) {
                    $this->set($game, 'raven_target', $id);
                    $this->log($game, "Le corbeau désigne {$this->label($game, $id)}.", GameEvent::MASTER);
                }
                break;

            case 'joueur_de_flute':
                foreach ($actions->first() ? [$actions->first()->target_id, $actions->first()->target2_id] : [] as $id) {
                    $charmed = $game->players->firstWhere('id', $id);
                    if ($charmed) {
                        $charmed->setFlag('charmed', true);
                        $charmed->save();
                        $this->log($game, "{$this->label($game, $id)} est envoûté.", GameEvent::MASTER);
                    }
                }
                break;
        }
    }

    private function finishWolves(Game $game): void
    {
        $tally = $this->wolfTally($game);
        $forced = $this->get($game, 'forced_victim');
        $victim = null;

        if ($forced && $game->players->firstWhere('id', $forced)?->is_alive) {
            $victim = $forced;
        } elseif ($tally->isNotEmpty()) {
            $top = $tally->max();
            $leaders = $tally->filter(fn (int $n) => $n === $top)->keys();
            $victim = $leaders->count() > 1 ? $leaders->random() : $leaders->first();
            if ($leaders->count() > 1) {
                $this->log($game, 'Égalité chez les loups : victime tirée au sort.', GameEvent::MASTER);
            }
        } else {
            $this->log($game, "Les loups n'ont désigné personne.", GameEvent::MASTER);
        }

        $this->set($game, 'victim', $victim);
        if ($victim) {
            $this->log($game, "Les loups dévorent {$this->label($game, $victim)}.", GameEvent::MASTER);
        }
    }

    /** @param array<int, int> $ids les joueurs choisis par le renard */
    private function foxSniff(Game $game, array $ids): bool
    {
        return $game->players->whereIn('id', $ids)->contains(fn (GamePlayer $p) => $this->isWolf($p));
    }

    /** @return array<int, int> ids des voisins vivants (gauche, droite) */
    public function neighbors(Game $game, GamePlayer $player): array
    {
        $ring = $game->players->filter(fn (GamePlayer $p) => $p->is_alive || $p->id === $player->id)->values();
        $count = $ring->count();
        $at = $ring->search(fn (GamePlayer $p) => $p->id === $player->id);

        if ($at === false || $count < 2) {
            return [];
        }

        return array_values(array_unique([
            $ring[($at - 1 + $count) % $count]->id,
            $ring[($at + 1) % $count]->id,
        ]));
    }

    // ------------------------------------------------------------------
    // Le jour se lève
    // ------------------------------------------------------------------

    private function resolveNight(Game $game): void
    {
        $game->phase = self::PHASE_DAY;
        $this->log($game, "☀️ Le jour se lève sur le village (jour {$game->day_number}).");

        $protected = $this->get($game, 'protected');
        $healed = $this->get($game, 'healed');
        $infected = $this->get($game, 'infected');
        $deaths = 0;

        $attacks = collect([
            ['id' => $this->get($game, 'victim'), 'cause' => 'loups'],
            ['id' => $this->get($game, 'victim2'), 'cause' => 'loups'],
            ['id' => $this->get($game, 'victim3'), 'cause' => 'loup_blanc'],
        ])->filter(fn ($a) => $a['id'])->unique('id');

        foreach ($attacks as $attack) {
            $p = $game->players->firstWhere('id', $attack['id']);
            if (! $p || ! $p->is_alive) {
                continue;
            }

            if ($p->id === $infected) {
                continue; // devenu loup, il survit
            }
            if ($p->id === $protected) {
                $this->log($game, "{$this->label($game, $p->id)} était protégé par le salvateur.", GameEvent::MASTER);

                continue;
            }
            if ($p->id === $healed) {
                continue; // déjà consigné au moment de la potion
            }
            if ($p->role === 'ancien' && ! $p->flag('ancien_hit') && $attack['cause'] === 'loups') {
                $p->setFlag('ancien_hit', true);
                $p->save();
                $this->log($game, "L'ancien {$this->label($game, $p->id)} survit à l'attaque des loups.", GameEvent::MASTER);

                continue;
            }

            $deaths += (int) $this->kill($game, $p, $attack['cause']);
        }

        if ($poisoned = $game->players->firstWhere('id', $this->get($game, 'poisoned'))) {
            $deaths += (int) $this->kill($game, $poisoned, 'sorciere');
        }

        if ($deaths === 0) {
            $this->log($game, "Personne n'est mort cette nuit.");
        }

        $bear = $game->players->first(fn (GamePlayer $p) => $p->is_alive && $p->role === 'montreur_d_ours');
        if ($bear && ! $this->get($game, 'powers_lost', false)) {
            $near = $game->players->whereIn('id', $this->neighbors($game, $bear));
            if ($near->contains(fn (GamePlayer $p) => $this->isWolf($p))) {
                $this->log($game, "🐻 L'ours grogne : un voisin du montreur d'ours est un loup-garou !");
            }
        }

        $raven = $game->players->firstWhere('id', $this->get($game, 'raven_target'));
        if ($raven && $raven->is_alive) {
            $this->log($game, "🐦‍⬛ Le corbeau a désigné {$this->label($game, $raven->id)} : 2 voix en plus au prochain vote.");
        }

        $this->afterDeaths($game, self::PHASE_DAY);
    }

    // ------------------------------------------------------------------
    // Morts, vote, victoire
    // ------------------------------------------------------------------

    private function lynch(Game $game, int $playerId): void
    {
        $player = $game->players->firstWhere('id', $playerId);
        if (! $player || ! $player->is_alive) {
            $game->phase = self::PHASE_DUSK;

            return;
        }

        if ($player->role === 'idiot_du_village' && ! $player->flag('no_vote') && ! $this->get($game, 'powers_lost', false)) {
            $player->setFlag('no_vote', true);
            $player->save();
            $this->log($game, "🤪 {$this->label($game, $player->id)} est l'idiot du village : il survit mais ne pourra plus voter.");
            $game->phase = self::PHASE_DUSK;

            return;
        }

        $this->log($game, "Le village élimine {$this->label($game, $player->id)}.");
        $this->kill($game, $player, 'vote');
        $this->afterDeaths($game, self::PHASE_DUSK);
    }

    /** Tue un joueur et applique les conséquences (amoureux, chasseur, modèle…). */
    private function kill(Game $game, GamePlayer $player, string $cause): bool
    {
        if (! $player->is_alive) {
            return false;
        }

        $player->is_alive = false;
        $player->save();

        $name = $this->label($game, $player->id);
        if ($game->reveal_dead_roles) {
            $this->log($game, "☠️ $name est mort(e). Il/elle était {$player->role_label}.");
        } else {
            $this->log($game, "☠️ $name est mort(e).");
            $this->log($game, "$name était {$player->role_label}.", GameEvent::MASTER);
        }

        if ($this->isWolf($player)) {
            $this->set($game, 'wolf_died', true);
        }

        if ($player->id === $this->get($game, 'mayor')) {
            $this->log($game, "Le maire est mort : le village n'a plus de maire.");
        }

        if ($player->role === 'chasseur' && ! $this->get($game, 'powers_lost', false)) {
            $this->set($game, 'pending_hunters', array_merge($this->get($game, 'pending_hunters', []), [$player->id]));
        }

        if ($player->role === 'ancien' && $cause === 'vote') {
            $this->set($game, 'powers_lost', true);
            $this->log($game, "👴 L'ancien est mort par le vote : les villageois perdent leurs pouvoirs.");
        }

        if ($player->role === 'ange' && (int) $game->day_number === 1 && in_array($cause, ['vote', 'loups', 'sorciere', 'loup_blanc'], true)) {
            $this->set($game, 'solo_winner', 'ange');
        }
        if ($player->role === 'bouffon' && $cause === 'vote') {
            $this->set($game, 'solo_winner', 'bouffon');
        }

        if ($player->id === $this->get($game, 'wild_model')) {
            $child = $game->players->first(fn (GamePlayer $p) => $p->is_alive && $p->role === 'enfant_sauvage');
            if ($child && ! $this->isWolf($child)) {
                $child->setFlag('wolf', true);
                $child->save();
                $this->log($game, 'Le modèle est mort : tu deviens loup-garou.', GameEvent::PLAYER, $child->id);
                $this->log($game, "L'enfant sauvage devient loup-garou.", GameEvent::MASTER);
            }
        }

        $lovers = $this->get($game, 'lovers', []);
        if (in_array($player->id, $lovers, true)) {
            $partnerId = collect($lovers)->first(fn ($id) => $id !== $player->id);
            $partner = $game->players->firstWhere('id', $partnerId);
            if ($partner && $partner->is_alive) {
                $this->log($game, "💔 {$this->label($game, $partner->id)} meurt de chagrin.");
                $this->kill($game, $partner, 'amour');
            }
        }

        return true;
    }

    /** Après une ou plusieurs morts : fin de partie ? chasseur à faire tirer ? sinon on reprend. */
    private function afterDeaths(Game $game, string $returnTo): void
    {
        $winner = $this->checkWin($game);

        // Les loups ne gagnent pas tant que le chasseur mort n'a pas tiré : sa balle peut tout changer.
        if ($winner === 'loups' && $this->pendingHunter($game)) {
            $winner = null;
        }

        if ($winner) {
            $this->finish($game, $winner);

            return;
        }

        if ($this->pendingHunter($game)) {
            if ($game->phase !== self::PHASE_HUNTER) {
                $this->set($game, 'return_to', $returnTo);
            }
            $game->phase = self::PHASE_HUNTER;

            return;
        }

        $game->phase = $returnTo;
    }

    public function pendingHunter(Game $game): ?GamePlayer
    {
        $id = $this->get($game, 'pending_hunters', [])[0] ?? null;

        return $id ? $game->players->firstWhere('id', $id) : null;
    }

    public function checkWin(Game $game): ?string
    {
        if ($solo = $this->get($game, 'solo_winner')) {
            return $solo;
        }

        $alive = $game->players->filter(fn (GamePlayer $p) => $p->is_alive)->values();

        if ($alive->isEmpty()) {
            return 'personne';
        }

        // Le couple passe avant tout : s'il ne reste que les deux amoureux, ce sont eux qui gagnent.
        $lovers = $this->get($game, 'lovers', []);
        if ($alive->count() === 2 && $alive->every(fn (GamePlayer $p) => in_array($p->id, $lovers, true))) {
            return 'amoureux';
        }

        $flute = $alive->first(fn (GamePlayer $p) => $p->role === 'joueur_de_flute');
        if ($flute && $alive->every(fn (GamePlayer $p) => $p->id === $flute->id || $p->flag('charmed'))) {
            return 'joueur_de_flute';
        }

        if ($alive->count() === 1 && $alive[0]->role === 'loup_blanc') {
            return 'loup_blanc';
        }

        $wolves = $alive->filter(fn (GamePlayer $p) => $this->isWolf($p));

        if ($wolves->isEmpty()) {
            return $flute ? null : 'village';
        }

        if ($wolves->count() === $alive->count()) {
            return 'loups';
        }

        return null;
    }

    /** Ce joueur fait-il partie des gagnants de cette partie terminée ? (camp en fin de partie) */
    public function isWinner(Game $game, GamePlayer $p): bool
    {
        // Un couple de camps différents ne gagne qu'en tant que couple, jamais avec l'un des camps.
        if (in_array($game->winner, ['village', 'loups'], true)
            && $this->partnerOf($game, $p) !== null && $this->isMixedCouple($game)) {
            return false;
        }

        return match ($game->winner) {
            'village' => ! $this->isWolf($p) && config("loupgarou.roles.{$p->role}.team") !== 'solo',
            'loups' => $this->isWolf($p) && $p->role !== 'loup_blanc', // le loup blanc gagne seul
            'amoureux' => in_array($p->id, $this->get($game, 'lovers', []), true),
            'joueur_de_flute', 'loup_blanc', 'ange', 'bouffon' => $p->role === $game->winner,
            default => false,
        };
    }

    /** Camp du joueur à la fin de la partie (un villageois infecté est passé chez les loups). */
    public function campOf(GamePlayer $p): string
    {
        return $this->isWolf($p) ? 'loups' : (config("loupgarou.roles.{$p->role}.team") ?? 'village');
    }

    private function finish(Game $game, string $winner): void
    {
        $game->winner = $winner;
        $game->status = Game::ENDED;
        $game->phase = self::PHASE_ENDED;
        $name = config("loupgarou.winners.$winner", $winner);
        $this->log($game, match ($winner) {
            'loups' => "🏆 Fin de la partie : $name l'emportent !",
            'personne', 'maitre' => "🏁 Fin de la partie : $name.",
            default => "🏆 Fin de la partie : $name l'emporte !",
        });
    }

    // ------------------------------------------------------------------
    // Votes
    // ------------------------------------------------------------------

    public function canVote(GamePlayer $p): bool
    {
        return $p->is_alive && ! $p->flag('no_vote');
    }

    /** @return Collection<int, int> joueur => voix (maire et corbeau compris), du plus voté au moins voté */
    public function voteTally(Game $game): Collection
    {
        $voters = $game->players->filter(fn (GamePlayer $p) => $this->canVote($p))->pluck('id');

        $mayorId = $this->mayor($game)?->id;

        $tally = $this->actionsOf($game, 'vote')
            ->filter(fn (GameAction $a) => $voters->contains($a->game_player_id) && $a->target_id)
            ->groupBy('target_id')
            ->map(fn (Collection $votes) => $votes->sum(fn (GameAction $a) => $a->game_player_id === $mayorId ? 2 : 1));

        $raven = $this->get($game, 'raven_target');
        if ($raven && $game->players->firstWhere('id', $raven)?->is_alive) {
            $tally[$raven] = ($tally[$raven] ?? 0) + 2;
        }

        return $tally->sortDesc();
    }

    // ------------------------------------------------------------------
    // Utilitaires
    // ------------------------------------------------------------------

    public function isWolf(GamePlayer $p): bool
    {
        return config("loupgarou.roles.{$p->role}.team") === 'loups' || (bool) $p->flag('wolf');
    }

    public function label(Game $game, ?int $playerId): string
    {
        $p = $game->players->firstWhere('id', $playerId);

        return $p ? "n°{$p->number} {$p->display_name}" : '?';
    }

    public function log(Game $game, string $message, string $visibility = GameEvent::PUBLIC, ?int $playerId = null): void
    {
        GameEvent::create([
            'game_id' => $game->id,
            'day_number' => $game->day_number,
            'visibility' => $visibility,
            'game_player_id' => $playerId,
            'message' => $message,
        ]);
    }

    public function get(Game $game, string $key, mixed $default = null): mixed
    {
        return data_get($game->state ?? [], $key, $default);
    }

    /**
     * Écrit dans la mémoire de la partie (à sauvegarder ensuite avec $game->save()).
     *
     * @param  string|array<string, mixed>  $key
     */
    public function set(Game $game, string|array $key, mixed $value = null): void
    {
        $state = $game->state ?? [];
        foreach (is_array($key) ? $key : [$key => $value] as $k => $v) {
            $state[$k] = $v;
        }
        $game->state = $state;
    }
}
