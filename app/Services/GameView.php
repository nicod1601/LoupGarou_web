<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameAction;
use App\Models\GameEvent;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Prépare ce que chacun a le droit de voir : le maître du jeu voit tout et pilote,
 * un joueur ne voit que son profil, son éventuel choix à faire et les annonces publiques.
 */
class GameView
{
    public function __construct(private GameEngine $engine, private AutoMaster $auto, private TableNotices $notices) {}

    /** @return array<string, mixed> */
    public function screen(Game $game, User $user): array
    {
        $game->load(['master', 'creator', 'roles', 'players.user']);

        $me = $game->players->firstWhere('user_id', $user->id);
        $isMaster = $game->isMaster($user);
        // Mode fantôme : un joueur éliminé voit tout, comme le maître (mais sans rien piloter).
        $isGhost = $me !== null && ! $me->is_alive && $game->ghost_mode && $game->isOngoing();

        $data = [
            'game' => $game,
            'isMaster' => $isMaster,
            // L'hôte lance, relance et arrête la partie (le créateur quand le maître est automatique).
            'isHost' => $game->isHost($user),
            'me' => $me,
            // Le maire est connu de tous.
            'mayorId' => $game->isStarted() ? $this->engine->mayor($game)?->id : null,
            'rolesConfig' => config('loupgarou.roles'),
            'canJoin' => $game->isWaiting() && ! $me && ! $isMaster && ! $game->isFull(),
            // L'hôte peut lancer sans que la table soit complète, en retirant des rôles.
            'canStartShort' => $game->isWaiting() && ! $game->isFull() && $game->players->count() >= config('loupgarou.min_players'),
            'canDelete' => $isMaster || $user->id === $game->creator_id || $user->isAdmin(),
            'seats' => collect(range(1, $game->max_players))
                ->map(fn (int $n) => $game->players->firstWhere('number', $n) ?? $n),
            'events' => $this->events($game, $me, $isMaster || $isGhost),
            'master' => null,
            'player' => null,
            'winner' => $game->winner ? config("loupgarou.winners.{$game->winner}", $game->winner) : null,
            'timer' => $this->clock($game, $me),
            'recap' => $game->isEnded() ? $this->recap($game) : null,
            'nextGame' => $game->next_game_id ? route('games.show', $game->next_game_id) : null,
            // Garder l'écran allumé tant que la partie tourne (maître et joueurs).
            'wake' => $game->isOngoing() && ($isMaster || $me !== null),
            // Ambiance de la carte : la nuit l'assombrit.
            'mapPhase' => $game->isWaiting() ? 'waiting' : ($game->isEnded() ? 'ended' : $game->phase),
            // Mode Table : la nuit, l'écran des joueurs devient très sombre (aucune lumière ne trahit qui joue).
            'dim' => $game->table_mode && $game->isOngoing() && $game->phase === GameEngine::PHASE_NIGHT && ! $isMaster,
        ];

        if ($game->isStarted()) {
            if ($isMaster) {
                $data['master'] = $this->master($game);
            } elseif ($me) {
                $data['player'] = $this->player($game, $me, $isGhost);
            }
        }

        return $data;
    }

    // ------------------------------------------------------------------
    // Compte à rebours
    // ------------------------------------------------------------------

    /**
     * Le compte à rebours affiché en haut de l'écran : le minuteur du débat ou du vote,
     * ou, sans maître humain, le temps qui reste avant que le site passe à la suite.
     * La nuit, seuls les joueurs qui ont encore un choix à faire voient le temps de l'étape
     * (les autres n'apprennent rien du rythme des étapes).
     *
     * @return array{label: string, seconds: int, ends_at: int}|null
     */
    private function clock(Game $game, ?GamePlayer $me): ?array
    {
        $timer = $this->engine->timer($game);
        if ($timer) {
            return [
                'label' => match ($timer['phase']) {
                    GameEngine::PHASE_ELECTION => 'Temps pour se présenter',
                    GameEngine::PHASE_MAYOR_VOTE => 'Temps pour élire le maire',
                    GameEngine::PHASE_VOTE => 'Temps pour voter',
                    default => 'Temps de débat',
                },
                'seconds' => $timer['seconds'],
                'ends_at' => $timer['ends_at'],
            ];
        }

        if (! $game->auto_master || ! $game->isOngoing()) {
            return null;
        }

        $deadline = $this->auto->deadline($game);
        if ($deadline === null) {
            return null;
        }

        $label = match ($game->phase) {
            GameEngine::PHASE_INTRO, GameEngine::PHASE_DUSK => 'La nuit tombe dans',
            GameEngine::PHASE_HUNTER => 'Le chasseur doit tirer avant',
            GameEngine::PHASE_TIE => 'Manche de pierre-feuille-ciseaux',
            GameEngine::PHASE_NIGHT => $me && $this->waitsFor($game, $me) ? 'Temps pour jouer' : null,
            default => null,
        };

        return $label ? ['label' => $label] + $deadline : null;
    }

    /** Ce joueur a encore un choix à faire à l'étape de nuit en cours. */
    private function waitsFor(Game $game, GamePlayer $me): bool
    {
        $step = $this->engine->currentStep($game);

        return $step !== null
            && config("loupgarou.night_steps.$step.kind") !== 'info'
            && $this->engine->isActive($game, $step, $me)
            && ! $this->engine->actionsOf($game, $step)->has($me->id);
    }

    // ------------------------------------------------------------------
    // Journal
    // ------------------------------------------------------------------

    /** @param bool $seesSecrets maître du jeu ou fantôme : voit aussi le journal secret */
    private function events(Game $game, ?GamePlayer $me, bool $seesSecrets): Collection
    {
        return GameEvent::where('game_id', $game->id)
            ->where(function ($q) use ($game, $me, $seesSecrets) {
                $q->where('visibility', GameEvent::PUBLIC);
                if ($seesSecrets) {
                    $q->orWhere('visibility', GameEvent::MASTER);
                }
                // Mode Table : une info privée passe par le toucher du maître, pas par le journal
                // (le journal doit rester le même sur tous les téléphones).
                if ($me && ! $game->table_mode) {
                    $q->orWhere(fn ($q) => $q->where('visibility', GameEvent::PLAYER)->where('game_player_id', $me->id));
                }
            })
            ->orderByDesc('id')
            ->limit(60)
            ->get();
    }

    /**
     * Récap d'une partie terminée : qui était qui, puis tout le journal (secrets compris) et les votes, nuit après nuit.
     *
     * @return array{
     *     players: Collection<int, array{player: GamePlayer, camp: string, won: bool}>,
     *     days: Collection<int, array{day: int, events: Collection<int, GameEvent>, votes: Collection<int, string>}>
     * }
     */
    private function recap(Game $game): array
    {
        $e = $this->engine;

        $votes = GameAction::where('game_id', $game->id)->where('step', 'vote')->orderBy('id')->get()->groupBy('night');

        $days = GameEvent::where('game_id', $game->id)
            ->whereIn('visibility', [GameEvent::PUBLIC, GameEvent::MASTER])
            ->orderBy('id')
            ->get()
            ->groupBy('day_number')
            ->map(fn (Collection $events, int $day) => [
                'day' => $day,
                'events' => $events,
                'votes' => ($votes->get($day) ?? collect())
                    ->map(fn (GameAction $a) => $e->label($game, $a->game_player_id).' → '.$e->label($game, $a->target_id))
                    ->values(),
            ])
            ->values();

        return [
            'players' => $game->players->map(fn (GamePlayer $p) => [
                'player' => $p,
                'camp' => $e->campOf($p),
                'won' => $e->isWinner($game, $p),
            ]),
            'days' => $days,
        ];
    }

    // ------------------------------------------------------------------
    // Maître du jeu
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function master(Game $game): array
    {
        $e = $this->engine;
        $alive = $game->players->filter(fn (GamePlayer $p) => $p->is_alive);

        $view = [
            'phase' => $game->phase,
            'say' => null,
            'next' => null,
            'step' => null,
            'vote' => null,
            'election' => null,
            'tie' => null,
            'hunter' => null,
            'alive' => $alive,
            'roster' => $game->players->map(fn (GamePlayer $p) => [
                'player' => $p,
                'tags' => $this->tags($game, $p),
            ]),
            'secrets' => $this->secrets($game),
            // Mode Table : les infos à donner en touchant les joueurs, pas encore données.
            'touch' => $game->isOngoing() ? $this->notices->pending($game) : collect(),
            // Marques sur la carte : votes des loups la nuit, voix du village au vote.
            'marks' => match ($game->phase) {
                GameEngine::PHASE_NIGHT => $e->currentStep($game) === 'loups' ? $e->wolfTally($game)->all() : [],
                GameEngine::PHASE_MAYOR_VOTE => $e->mayorTally($game)->all(),
                GameEngine::PHASE_VOTE => $e->voteTally($game)->all(),
                default => [],
            },
        ];

        switch ($game->phase) {
            case GameEngine::PHASE_INTRO:
                $view['say'] = 'Laisse les joueurs lire leur carte. Quand tout le monde est prêt : « Village, endormez-vous. »';
                $view['next'] = ['route' => 'games.master.night', 'label' => 'Faire tomber la nuit', 'icon' => 'moon'];
                break;

            case GameEngine::PHASE_DUSK:
                $view['say'] = 'Le village a voté. La nuit tombe : « Village, endormez-vous. »';
                $view['next'] = ['route' => 'games.master.night', 'label' => 'Faire tomber la nuit', 'icon' => 'moon'];
                break;

            case GameEngine::PHASE_NIGHT:
                $view['step'] = $this->masterStep($game);
                break;

            case GameEngine::PHASE_DAY:
                $view['say'] = 'Annonce les morts de la nuit (voir le journal) et laisse le village débattre.';
                $view['next'] = ['route' => 'games.master.vote', 'label' => 'Ouvrir le vote', 'icon' => 'ballot'];
                if ($e->electionDue($game)) {
                    $view['say'] = 'Annonce les morts de la nuit (voir le journal), puis : « Le village va élire son maire. »';
                    $view['next'] = ['route' => 'games.master.election', 'label' => "Ouvrir l'élection du maire", 'icon' => 'trophy'];
                }
                break;

            case GameEngine::PHASE_ELECTION:
                $view['election'] = ['candidates' => $e->candidates($game)];
                $view['say'] = 'Les joueurs qui veulent être maire se présentent depuis leur écran.';
                break;

            case GameEngine::PHASE_MAYOR_VOTE:
                $view['election'] = $this->masterElection($game);
                $view['say'] = 'Le village vote pour son maire. Valide l\'élection quand tu le souhaites.';
                break;

            case GameEngine::PHASE_VOTE:
                $view['vote'] = $this->masterVote($game);
                $view['say'] = 'Les joueurs votent depuis leur téléphone. Tu peux clore le vote quand tu le souhaites.';
                break;

            case GameEngine::PHASE_TIE:
                $view['tie'] = $game->players->whereIn('id', $e->get($game, 'vote_tie', []))->values();
                $view['say'] = 'Égalité parfaite et pas de bouc émissaire : à toi de trancher.';
                break;

            case GameEngine::PHASE_HUNTER:
                $view['hunter'] = $e->pendingHunter($game);
                $view['say'] = 'Le chasseur est mort : il va désigner quelqu\'un sur son téléphone.';
                break;
        }

        return $view;
    }

    /** @return array<string, mixed> */
    private function masterStep(Game $game): array
    {
        $e = $this->engine;
        $step = $e->currentStep($game);
        $def = config("loupgarou.night_steps.$step");
        $actions = $e->actionsOf($game, $step);

        $actors = $e->stepActors($game, $step)->map(function (GamePlayer $p) use ($game, $step, $e, $actions, $def) {
            $active = $e->isActive($game, $step, $p);
            $action = $actions->get($p->id);
            // Mode Table : un nouveau loup ne joue qu'une fois que le maître l'a touché.
            $untouched = $def['actors'] === 'wolves' && ! $action && $this->notices->isWaiting($game, $p, wolf: true);

            return [
                'player' => $p,
                'active' => $active,
                'done' => $action !== null,
                'summary' => $action ? $this->describe($game, $step, $action) : null,
                'state' => match (true) {
                    ! $p->is_alive => 'dead',
                    $def['kind'] === 'info' || ! $active => 'none',
                    $untouched => 'touch',
                    $action !== null => 'done',
                    default => 'waiting',
                },
            ];
        });

        $pending = $actors->where('state', 'waiting')->count();
        $upcoming = $e->upcomingStep($game);

        $extra = [];
        if ($step === 'loups') {
            $extra['tally'] = $e->wolfTally($game)->map(fn (int $n, int $id) => [
                'player' => $game->players->firstWhere('id', $id),
                'votes' => $n,
            ])->values();
            $extra['forced'] = $e->get($game, 'forced_victim');
            $extra['candidates'] = $game->players->filter(fn (GamePlayer $p) => $p->is_alive)->values();
        }
        if ($step === 'sorciere') {
            $extra['victims'] = $e->victims($game);
            $extra['potions'] = $e->get($game, 'witch');
        }
        if ($step === 'comedien') {
            $extra['note'] = 'Cartes restantes : '.($this->roleNames($e->get($game, 'comedian_cards', [])) ?: 'aucune').'.';
        }
        if ($step === 'renard' || $step === 'voyante') {
            $extra['note'] = 'Le résultat est donné directement au joueur sur son téléphone.';
        }
        if ($step === 'cupidon' && $game->table_mode) {
            $extra['note'] = 'Mode Table : à l\'étape suivante, tu iras toucher les deux amoureux. Leur téléphone ne leur dira rien.';
        }

        return [
            'key' => $step,
            'def' => $def,
            'actors' => $actors,
            'pending' => $pending,
            'extra' => $extra,
            'number' => $e->get($game, 'step_index', 0) + 1,
            'total' => count($e->get($game, 'steps', [])),
            'upcoming' => $upcoming ? config("loupgarou.night_steps.$upcoming.name") : null,
        ];
    }

    /** @param array<int, string> $roles */
    private function roleNames(array $roles): string
    {
        return collect($roles)->map(fn (string $role) => config("loupgarou.roles.$role.label"))->implode(', ');
    }

    /** « n°1 Ana, n°2 Bob et n°3 Cléo » */
    private function names(Game $game, array $ids): string
    {
        return collect($ids)->map(fn (int $id) => $this->engine->label($game, $id))->join(', ', ' et ');
    }

    private function describe(Game $game, string $step, GameAction $action): string
    {
        $e = $this->engine;
        $kind = config("loupgarou.night_steps.$step.kind");

        // Étape facultative passée (corbeau, loup blanc…).
        if ($action->target_id === null && $action->data === null) {
            return 'ne fait rien';
        }

        return match ($kind) {
            'pick_one', 'wolves' => '→ '.$e->label($game, $action->target_id)
                .($step === 'voyante' ? ' (voit : '.config('loupgarou.roles.'.$action->data['role'].'.label').')' : ''),
            'pick_two' => '→ '.$this->names($game, array_filter([$action->target_id, $action->target2_id])),
            'pick_three' => '→ '.$this->names($game, $action->data['targets']).($action->data['wolf'] ? ' (il y a un loup)' : ' (aucun loup)'),
            'role_card' => 'joue : '.config('loupgarou.roles.'.$action->data['card'].'.label'),
            'camp' => 'choisit : '.$action->data['camp'],
            'infect' => ($action->data['infect'] ?? false) ? 'infecte la victime' : "n'infecte pas",
            'witch' => collect([
                ! empty($action->data['heal']) ? 'sauve '.$e->label($game, $action->data['heal']) : null,
                ! empty($action->data['poison']) ? 'empoisonne '.$e->label($game, $action->data['poison']) : null,
            ])->filter()->implode(' et ') ?: 'ne fait rien',
            default => 'a joué',
        };
    }

    /** @return array<string, mixed> */
    private function masterElection(Game $game): array
    {
        $e = $this->engine;
        $actions = $e->actionsOf($game, 'maire');
        $tally = $e->mayorTally($game);

        return [
            'candidates' => $e->candidates($game)
                ->map(fn (GamePlayer $p) => ['player' => $p, 'votes' => $tally->get($p->id, 0)])
                ->sortByDesc('votes')
                ->values(),
            'leaders' => $game->players->whereIn('id', $e->mayorLeaders($game))->values(),
            'voters' => $game->players->filter(fn (GamePlayer $p) => $e->canVote($p))->values()
                ->map(fn (GamePlayer $p) => [
                    'player' => $p,
                    'target_player' => $game->players->firstWhere('id', $actions->get($p->id)?->target_id),
                ]),
        ];
    }

    /** @return array<string, mixed> */
    private function masterVote(Game $game): array
    {
        $e = $this->engine;
        $actions = $e->actionsOf($game, 'vote');
        $voters = $game->players->filter(fn (GamePlayer $p) => $e->canVote($p))->values();

        return [
            'tally' => $e->voteTally($game)->map(fn (int $n, int $id) => [
                'player' => $game->players->firstWhere('id', $id),
                'votes' => $n,
            ])->values(),
            'voters' => $voters->map(fn (GamePlayer $p) => [
                'player' => $p,
                'target' => $actions->get($p->id)?->target_id,
                'target_player' => $game->players->firstWhere('id', $actions->get($p->id)?->target_id),
            ]),
            'raven' => $e->get($game, 'raven_target'),
            'mayor' => $e->mayor($game)?->id,
        ];
    }

    /** @return array<int, array{role: string, label: string}> petites étiquettes secrètes sur un joueur (vues par le maître) */
    private function tags(Game $game, GamePlayer $p): array
    {
        $e = $this->engine;
        $tags = [];

        if ($e->isWolf($p) && config("loupgarou.roles.{$p->role}.team") !== 'loups') {
            $tags[] = ['role' => 'loup_garou', 'label' => 'loup'];
        }
        if (in_array($p->id, $e->get($game, 'lovers', []), true)) {
            $tags[] = ['role' => 'cupidon', 'label' => 'amoureux'];
        }
        if ($p->flag('charmed')) {
            $tags[] = ['role' => 'joueur_de_flute', 'label' => 'envoûté'];
        }
        if ($p->flag('infected')) {
            $tags[] = ['role' => 'infect_pere_des_loups', 'label' => 'infecté'];
        }
        if ($p->flag('no_vote')) {
            $tags[] = ['role' => 'idiot_du_village', 'label' => 'sans vote'];
        }
        if ($p->id === $e->get($game, 'wild_model')) {
            $tags[] = ['role' => 'enfant_sauvage', 'label' => 'modèle'];
        }
        if ($p->id === $e->get($game, 'raven_target')) {
            $tags[] = ['role' => 'corbeau', 'label' => 'désigné'];
        }
        if ($p->id === $e->get($game, 'protected') && $game->phase !== GameEngine::PHASE_NIGHT) {
            $tags[] = ['role' => 'salvateur', 'label' => 'protégé'];
        }

        return $tags;
    }

    /**
     * Tout ce que le maître sait en plus des rôles : loups, couple, infecté, envoûtés…
     * Seuls les groupes qui concernent la partie en cours sont renvoyés.
     *
     * @return array{
     *     groups: array<int, array{role: string, title: string, players: Collection<int, GamePlayer>, note: ?string}>,
     *     notes: array<int, array{role: string, text: string}>
     * }
     */
    private function secrets(Game $game): array
    {
        $e = $this->engine;
        $players = $game->players;
        $pick = fn (array $ids) => $players->whereIn('id', array_filter($ids))->values();
        $flagged = fn (string $flag) => $players->filter(fn (GamePlayer $p) => $p->flag($flag))->values();

        $dog = $players->first(fn (GamePlayer $p) => $p->role === 'chien_loup' && $p->flag('camp'));

        $groups = [
            ['role' => 'loup_garou', 'title' => 'Loups-garous', 'players' => $players->filter(fn (GamePlayer $p) => $e->isWolf($p))->values(), 'note' => null],
            ['role' => 'cupidon', 'title' => 'Le couple', 'players' => $pick($e->get($game, 'lovers', [])), 'note' => "Si l'un meurt, l'autre aussi."],
            ['role' => 'infect_pere_des_loups', 'title' => 'Infecté', 'players' => $flagged('infected'), 'note' => null],
            ['role' => 'joueur_de_flute', 'title' => 'Envoûtés', 'players' => $flagged('charmed'), 'note' => null],
            ['role' => 'idiot_du_village', 'title' => 'Sans droit de vote', 'players' => $flagged('no_vote'), 'note' => null],
            ['role' => 'enfant_sauvage', 'title' => "Modèle de l'enfant sauvage", 'players' => $pick([$e->get($game, 'wild_model')]), 'note' => null],
            ['role' => 'corbeau', 'title' => 'Désigné par le corbeau', 'players' => $pick([$e->get($game, 'raven_target')]), 'note' => '+2 voix au prochain vote.'],
            ['role' => 'salvateur', 'title' => 'Protégé du salvateur', 'players' => $game->phase === GameEngine::PHASE_NIGHT ? collect() : $pick([$e->get($game, 'protected')]), 'note' => null],
            ['role' => 'chien_loup', 'title' => 'Chien-loup', 'players' => $dog ? collect([$dog]) : collect(), 'note' => $dog ? 'A choisi le camp : '.($dog->flag('camp') === 'loups' ? 'les loups-garous.' : 'le village.') : null],
        ];

        $notes = [];
        $witch = $e->get($game, 'witch');
        if ($witch && $players->contains('role', 'sorciere')) {
            $notes[] = ['role' => 'sorciere', 'text' => 'Potion de vie : '.($witch['life'] ? 'disponible' : 'utilisée').' · potion de mort : '.($witch['death'] ? 'disponible' : 'utilisée').'.'];
        }
        if ($players->contains('role', 'infect_pere_des_loups')) {
            $notes[] = ['role' => 'infect_pere_des_loups', 'text' => "Pouvoir d'infection : ".($e->get($game, 'infect_used') ? 'déjà utilisé.' : 'encore disponible.')];
        }
        if ($players->contains('role', 'comedien')) {
            $notes[] = ['role' => 'comedien', 'text' => 'Cartes restantes : '.($this->roleNames($e->get($game, 'comedian_cards', [])) ?: 'aucune').'.'];
        }
        if ($e->get($game, 'powers_lost')) {
            $notes[] = ['role' => 'ancien', 'text' => "L'ancien est mort par le vote : les villageois ont perdu leurs pouvoirs."];
        }

        return [
            'groups' => array_values(array_filter($groups, fn (array $g) => $g['players']->isNotEmpty())),
            'notes' => $notes,
        ];
    }

    // ------------------------------------------------------------------
    // Joueur
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function player(Game $game, GamePlayer $me, bool $isGhost): array
    {
        $prompt = $this->prompt($game, $me);
        $playing = $me->is_alive && $game->isOngoing();

        return [
            'prompt' => $prompt,
            // Mode Table : aucun téléphone ne vibre, le maître du jeu appelle à voix haute.
            'attention' => $game->table_mode ? null : $this->attention($game, $me, $prompt),
            'info' => $this->privateInfo($game, $me),
            // Mode Table : ce que le maître lui a déjà dit en le touchant, écrit en petit sous son rôle.
            'status' => $this->notices->touchedFor($game, $me)->pluck('text')->all(),
            'team' => config('loupgarou.teams.'.(config("loupgarou.roles.{$me->role}.team") ?? '')),
            'manual' => in_array($me->role, config('loupgarou.manual_roles'), true),
            // Carte cachée (« maintenir pour voir ») et notes de suspicion : seulement en cours de jeu.
            'hideRole' => $playing,
            'notes' => $playing,
            'ghost' => $isGhost,
            'secrets' => $isGhost ? $this->secrets($game) : null,
            // Sans maître humain, ou autour d'une table, tous les vivants touchent des lucioles la nuit :
            // tout le monde a le doigt sur l'écran, on ne devine pas qui joue un rôle.
            'fireflies' => $playing && ($game->auto_master || $game->table_mode) && $game->phase === GameEngine::PHASE_NIGHT,
        ];
    }

    /**
     * Une action attend le joueur : sert à le prévenir (vibration, titre de l'onglet).
     * La clé change à chaque nouvelle action, pour ne prévenir qu'une fois.
     *
     * @param  array<string, mixed>  $prompt
     * @return array{key: string, night: bool}|null
     */
    private function attention(Game $game, GamePlayer $me, array $prompt): ?array
    {
        if (! in_array($prompt['type'], ['target', 'camp', 'infect', 'witch', 'cards', 'duel'], true)) {
            return null;
        }

        $done = $prompt['submitted'] ?? (($prompt['selected'] ?? null) !== null);
        if ($done) {
            return null;
        }

        return [
            'key' => implode('-', [$game->id, $me->id, $game->day_number, $game->phase, $prompt['step'] ?? $prompt['action'] ?? $prompt['type']]),
            'night' => $game->phase === GameEngine::PHASE_NIGHT,
        ];
    }

    /**
     * Ce que le joueur doit faire (ou attendre) maintenant.
     *
     * @return array<string, mixed>
     */
    private function prompt(Game $game, GamePlayer $me): array
    {
        $e = $this->engine;
        $auto = $game->auto_master;

        if ($game->isEnded()) {
            return ['type' => 'ended'];
        }

        if ($game->phase === GameEngine::PHASE_HUNTER && $e->pendingHunter($game)?->id === $me->id) {
            return [
                'type' => 'target', 'action' => 'hunter', 'max' => 1,
                'title' => 'Dernière balle !', 'icon' => 'bow',
                'help' => 'Tu es mort : choisis un joueur à emporter avec toi.',
                'options' => $game->players->filter(fn (GamePlayer $p) => $p->is_alive)->values(),
                'selected' => [], 'submitted' => false, 'button' => 'Tirer',
            ];
        }

        if (! $me->is_alive) {
            return ['type' => 'dead'];
        }

        switch ($game->phase) {
            case GameEngine::PHASE_INTRO:
            case GameEngine::PHASE_DUSK:
                return ['type' => 'wait', 'title' => 'Le village est éveillé', 'help' => $auto
                    ? 'La nuit va bientôt tomber. Quand ce sera ton tour, ton écran te le dira.'
                    : 'Le maître du jeu va bientôt faire tomber la nuit.'];

            case GameEngine::PHASE_ELECTION:
                $candidates = $e->candidates($game);

                return [
                    'type' => 'candidacy',
                    'candidate' => $candidates->contains('id', $me->id),
                    'candidates' => $candidates->map(fn (GamePlayer $p) => $e->label($game, $p->id))->all(),
                ];

            case GameEngine::PHASE_MAYOR_VOTE:
                if (! $e->canVote($me)) {
                    return ['type' => 'wait', 'title' => 'Tu ne peux plus voter', 'icon' => 'lock', 'help' => 'Tu as perdu ton droit de vote.'];
                }
                $mine = $e->actionsOf($game, 'maire')->get($me->id);
                $candidates = $e->candidates($game);

                return [
                    'type' => 'target', 'action' => 'mayor', 'max' => 1,
                    'title' => 'Qui sera maire ?', 'icon' => 'trophy',
                    'help' => 'Candidats : '.$this->names($game, $candidates->pluck('id')->all()).'. Ton vote reste modifiable jusqu\'à la validation.',
                    'options' => $candidates,
                    'selected' => $mine && $candidates->contains('id', $mine->target_id) ? [$mine->target_id] : [],
                    'submitted' => (bool) $mine, 'button' => 'Voter',
                ];

            case GameEngine::PHASE_DAY:
                if ($e->electionDue($game)) {
                    return ['type' => 'wait', 'title' => 'Le jour est levé', 'icon' => 'sun', 'help' => 'Le village va élire son maire.'];
                }

                return ['type' => 'wait', 'title' => 'Le jour est levé', 'icon' => 'sun', 'help' => $auto
                    ? 'Discutez entre vous : le vote s\'ouvrira à la fin du temps de débat.'
                    : 'Discutez entre vous. Le maître du jeu ouvrira le vote.'];

            case GameEngine::PHASE_TIE:
                return $auto ? $this->duelPrompt($game, $me) : ['type' => 'wait', 'title' => 'Égalité', 'help' => 'Le maître du jeu tranche.'];

            case GameEngine::PHASE_HUNTER:
                return ['type' => 'wait', 'title' => 'Le chasseur va tirer', 'icon' => 'bow', 'help' => 'Patientez un instant.'];

            case GameEngine::PHASE_VOTE:
                if (! $e->canVote($me)) {
                    return ['type' => 'wait', 'title' => 'Tu ne peux plus voter', 'icon' => 'lock', 'help' => 'Tu as perdu ton droit de vote.'];
                }
                $mine = $e->actionsOf($game, 'vote')->get($me->id);

                return [
                    'type' => 'target', 'action' => 'vote', 'max' => 1,
                    'title' => 'Qui éliminer ?', 'icon' => 'ballot',
                    'help' => $auto
                        ? 'Ton vote peut être modifié jusqu\'à la fin du temps. Le vote se clôt aussi quand tout le monde a voté.'
                        : 'Ton vote peut être modifié tant que le maître n\'a pas clos le vote.',
                    'options' => $game->players->filter(fn (GamePlayer $p) => $p->is_alive && $p->id !== $me->id)->values(),
                    'selected' => $mine ? [$mine->target_id] : [], 'submitted' => (bool) $mine, 'button' => 'Voter',
                ];

            case GameEngine::PHASE_NIGHT:
                return $this->nightPrompt($game, $me);
        }

        return ['type' => 'wait', 'title' => '…', 'help' => ''];
    }

    /**
     * Égalité au vote sans maître humain : les ex æquo jouent à pierre-feuille-ciseaux, les autres regardent.
     *
     * @return array<string, mixed>
     */
    private function duelPrompt(Game $game, GamePlayer $me): array
    {
        $duel = $this->auto->duel($game);
        $players = collect($duel['players'] ?? [])->map(fn (int $id) => $this->engine->label($game, $id))->implode(', ');

        if (! $duel || ! in_array($me->id, $duel['players'], true)) {
            return ['type' => 'wait', 'title' => 'Égalité', 'icon' => 'scale', 'help' => "$players se départagent au pierre-feuille-ciseaux. Le perdant est éliminé."];
        }

        return [
            'type' => 'duel', 'step' => 'duel-'.$duel['round'],
            'title' => 'Pierre, feuille, ciseaux !', 'icon' => 'scale',
            'help' => "Égalité au vote entre $players. Choisis ton signe : le perdant est éliminé. Sans choix à temps, le hasard choisit pour toi.",
            'round' => $duel['round'],
            'selected' => $duel['choices'][$me->id] ?? null,
            'submitted' => isset($duel['choices'][$me->id]),
        ];
    }

    /** @return array<string, mixed> */
    private function nightPrompt(Game $game, GamePlayer $me): array
    {
        $e = $this->engine;
        $step = $e->currentStep($game);
        $sleep = ['type' => 'sleep', 'title' => 'C\'est la nuit', 'icon' => 'moon', 'help' => match (true) {
            $game->auto_master => 'Tu dors. Attrape les lucioles en attendant : si c\'est ton tour, ton écran te le dira.',
            $game->table_mode => 'Ferme les yeux. Garde un doigt sur l\'écran et touche les lucioles : tout le monde fait pareil.',
            default => 'Ferme les yeux et attends que le maître du jeu t\'appelle.',
        }];

        if ($step === null || ! $e->stepActors($game, $step)->contains('id', $me->id)) {
            return $sleep;
        }

        // Mode Table : ce qui se fait au toucher (les amoureux) n'apparaît pas sur le téléphone.
        if ($game->table_mode && in_array($step, config('loupgarou.touch_steps'), true)) {
            return $sleep;
        }

        $def = config("loupgarou.night_steps.$step");
        $kind = $def['kind'];
        $mine = $e->actionsOf($game, $step)->get($me->id);

        // Mode Table : un nouveau loup (infecté, enfant sauvage) dort tant que le maître ne l'a pas touché.
        if ($def['actors'] === 'wolves' && $this->notices->isWaiting($game, $me, wolf: true)) {
            return $sleep;
        }
        $base = ['title' => $def['title'], 'help' => $def['help'], 'step' => $step, 'optional' => $def['optional'] ?? false];

        if ($kind === 'info') {
            return $base + ['type' => 'info', 'lines' => $this->infoLines($game, $step, $me)];
        }

        if (! $e->isActive($game, $step, $me)) {
            // Sans maître humain, rien ne doit trahir le rôle : on dort comme tout le monde.
            if ($game->auto_master) {
                return $sleep;
            }

            return ['type' => 'woken', 'title' => 'Le maître du jeu t\'a réveillé', 'icon' => 'eye', 'help' => 'Tu n\'as aucune action possible cette nuit. Reste tranquille.'];
        }

        switch ($kind) {
            case 'pick_one':
            case 'wolves':
            case 'pick_two':
            case 'pick_three':
                $result = null;
                if ($mine && $step === 'voyante') {
                    $result = $e->label($game, $mine->target_id).' est '.config('loupgarou.roles.'.$mine->data['role'].'.label').'.';
                } elseif ($mine && $step === 'renard') {
                    $result = $mine->data['wolf']
                        ? 'Il y a au moins un loup-garou parmi ces trois joueurs.'
                        : 'Aucun loup-garou parmi eux : tu perds ton pouvoir.';
                }

                return $base + [
                    'type' => 'target', 'action' => 'night',
                    'max' => min($e->picksFor($kind), $e->options($game, $step, $me)->count()),
                    'options' => $e->options($game, $step, $me),
                    'selected' => $mine ? ($mine->data['targets'] ?? array_filter([$mine->target_id, $mine->target2_id])) : [],
                    'submitted' => $mine !== null,
                    'result' => $result,
                    'allies' => $kind === 'wolves' ? $this->wolfPicks($game, $me) : null,
                    'marks' => $kind === 'wolves' ? $this->wolfMarks($game, $me) : [],
                    'button' => $kind === 'wolves' ? 'Dévorer' : 'Valider',
                ];

            case 'role_card':
                return $base + [
                    'type' => 'cards',
                    'cards' => $e->get($game, 'comedian_cards', []),
                    'selected' => $mine?->data['card'] ?? null,
                    'submitted' => $mine !== null,
                ];

            case 'camp':
                return $base + ['type' => 'camp', 'selected' => $mine?->data['camp'] ?? null];

            case 'infect':
                return $base + [
                    'type' => 'infect',
                    'victim' => $e->get($game, 'victim') ? $e->label($game, $e->get($game, 'victim')) : null,
                    'selected' => $mine ? (($mine->data['infect'] ?? false) ? '1' : '0') : null,
                ];

            case 'witch':
                return $base + [
                    'type' => 'witch',
                    'victims' => $e->victims($game),
                    'potions' => $e->get($game, 'witch'),
                    'targets' => $game->players->filter(fn (GamePlayer $p) => $p->is_alive)->values(),
                    'heal' => $mine?->data['heal'] ?? null,
                    'poison' => $mine?->data['poison'] ?? null,
                    'submitted' => $mine !== null,
                ];
        }

        return $sleep;
    }

    /**
     * Les cibles des autres loups, en marques discrètes sur la carte.
     *
     * @return array<int, int> joueur visé => nombre de loups
     */
    private function wolfMarks(Game $game, GamePlayer $me): array
    {
        $wolves = $this->engine->stepActors($game, 'loups')->pluck('id');

        return $this->engine->actionsOf($game, 'loups')
            ->filter(fn (GameAction $a) => $a->game_player_id !== $me->id && $a->target_id && $wolves->contains($a->game_player_id))
            ->countBy('target_id')
            ->all();
    }

    /** Ce que les autres loups ont voté (les loups se concertent). */
    private function wolfPicks(Game $game, GamePlayer $me): Collection
    {
        $e = $this->engine;
        $actions = $e->actionsOf($game, 'loups');

        return $e->stepActors($game, 'loups')
            ->reject(fn (GamePlayer $p) => $p->id === $me->id)
            ->map(fn (GamePlayer $p) => [
                'player' => $p,
                'target' => $actions->get($p->id)?->target_id ? $e->label($game, $actions->get($p->id)->target_id) : null,
            ]);
    }

    /** @return array<int, string> */
    private function infoLines(Game $game, string $step, GamePlayer $me): array
    {
        $e = $this->engine;

        return $e->stepActors($game, $step)
            ->reject(fn (GamePlayer $p) => $p->id === $me->id)
            ->map(fn (GamePlayer $p) => $e->label($game, $p->id))
            ->values()
            ->all();
    }

    /**
     * Les informations secrètes que le joueur a le droit de connaître.
     *
     * @return array<int, array{role?: string, icon?: string, text: string}>
     */
    private function privateInfo(Game $game, GamePlayer $me): array
    {
        $e = $this->engine;
        $lines = [];
        $started = $game->phase !== GameEngine::PHASE_INTRO;
        $others = fn (Collection $players) => $players->reject(fn (GamePlayer $p) => $p->id === $me->id)
            ->map(fn (GamePlayer $p) => $e->label($game, $p->id))->implode(', ');

        $table = $game->table_mode;

        if ($e->isWolf($me) && $started && ! $this->notices->isWaiting($game, $me, wolf: true)) {
            $allies = $others($game->players->filter(fn (GamePlayer $p) => $e->isWolf($p)));
            $lines[] = ['role' => 'loup_garou', 'text' => $allies ? "Tes complices loups-garous : $allies." : 'Tu es le dernier loup-garou.'];
        }
        if ($me->flag('infected') && ! $table) {
            $lines[] = ['role' => 'infect_pere_des_loups', 'text' => 'Tu as été infecté : tu es maintenant un loup-garou et tu gagnes avec les loups.'];
        }
        if ($me->role === 'chien_loup' && $me->flag('camp')) {
            $lines[] = ['role' => 'chien_loup', 'text' => 'Tu as choisi le camp : '.($me->flag('camp') === 'loups' ? 'les loups-garous.' : 'le village.')];
        }
        if ($me->role === 'enfant_sauvage' && $e->get($game, 'wild_model')) {
            $turned = $e->isWolf($me) && ! $table ? ' Il est mort : tu es devenu loup-garou.' : '';
            $lines[] = ['role' => 'enfant_sauvage', 'text' => 'Ton modèle est '.$e->label($game, $e->get($game, 'wild_model')).'.'.$turned];
        }

        $lovers = $e->get($game, 'lovers', []);
        if (in_array($me->id, $lovers, true) && ! $table) {
            $partner = collect($lovers)->first(fn ($id) => $id !== $me->id);
            $lines[] = ['role' => 'cupidon', 'text' => 'Tu es amoureux de '.$e->label($game, $partner).'. Si l\'un de vous meurt, l\'autre aussi. Votre couple passe avant votre camp : restez les deux derniers pour gagner.'];
        }

        if (in_array($me->role, ['freres', 'soeurs'], true) && $started) {
            $kin = $others($game->players->where('role', $me->role));
            $lines[] = ['role' => $me->role, 'text' => ($me->role === 'freres' ? 'Tes frères : ' : 'Ta sœur : ').$kin.'.'];
        }

        if ($me->flag('charmed') && ! $table) {
            $lines[] = ['role' => 'joueur_de_flute', 'text' => 'Tu as été envoûté par le joueur de flûte.'];
        }
        if ($me->role === 'joueur_de_flute') {
            $charmed = $game->players->filter(fn (GamePlayer $p) => $p->flag('charmed'));
            if ($charmed->isNotEmpty()) {
                $lines[] = ['role' => 'joueur_de_flute', 'text' => 'Joueurs envoûtés : '.$others($charmed).'.'];
            }
        }
        if ($me->flag('no_vote')) {
            $lines[] = ['icon' => 'lock', 'text' => 'Tu as été démasqué : tu es toujours en vie mais tu ne peux plus voter.'];
        }
        if ($me->role === 'comedien' && ($card = $e->get($game, 'comedian_role'))) {
            $lines[] = ['role' => $card, 'text' => 'Cette nuit, tu joues : '.config("loupgarou.roles.$card.label").'.'];
        }
        if ($me->role === 'sorciere') {
            $witch = $e->get($game, 'witch');
            $lines[] = ['role' => 'sorciere', 'text' => 'Potion de vie : '.($witch['life'] ? 'disponible' : 'utilisée').' · potion de mort : '.($witch['death'] ? 'disponible' : 'utilisée').'.'];
        }
        if ($me->role === 'infect_pere_des_loups' && $e->get($game, 'infect_used')) {
            $lines[] = ['role' => 'infect_pere_des_loups', 'text' => 'Tu as déjà utilisé ton pouvoir d\'infection.'];
        }
        if ($e->get($game, 'powers_lost') && config("loupgarou.roles.{$me->role}.team") === 'village' && $me->role !== 'villageois') {
            $lines[] = ['role' => 'ancien', 'text' => 'L\'ancien est mort par le vote : les villageois ont perdu leurs pouvoirs.'];
        }

        // Historique des visions de la voyante / du renard.
        if (in_array($me->role, ['voyante', 'renard', 'comedien'], true)) {
            GameAction::where('game_id', $game->id)->where('game_player_id', $me->id)->whereIn('step', ['voyante', 'renard'])
                ->orderBy('night')->get()
                ->each(function (GameAction $a) use (&$lines, $game, $e) {
                    $lines[] = $a->step === 'voyante'
                        ? ['role' => 'voyante', 'text' => "Nuit {$a->night} : ".$e->label($game, $a->target_id).' est '.config("loupgarou.roles.{$a->data['role']}.label").'.']
                        : ['role' => 'renard', 'text' => "Nuit {$a->night} : ".$this->names($game, $a->data['targets'] ?? [$a->target_id]).' → '.($a->data['wolf'] ? 'au moins un loup' : 'aucun loup').'.'];
                });
        }

        return $lines;
    }
}
