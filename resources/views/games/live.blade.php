{{--
    Écran complet d'une partie (rafraîchi par JavaScript) : la légende à gauche, la carte du village à droite.
    Variables : voir App\Services\GameView::screen().
--}}
@php
    $prompt = $player['prompt'] ?? null;
    $phaseNames = [
        'intro' => ['Le village s\'éveille', 'dawn'], 'night' => ['Nuit', 'moon'], 'day' => ['Jour', 'sun'],
        'election' => ['Élection du maire', 'trophy'], 'mayor' => ['Élection du maire', 'trophy'],
        'vote' => ['Vote', 'ballot'], 'tie' => ['Égalité', 'scale'], 'hunter' => ['Le chasseur', 'bow'], 'dusk' => ['Crépuscule', 'dawn'],
    ];

    // Désigner un joueur se fait directement sur la carte (le formulaire est dans la légende).
    $pick = null;
    if ($prompt && $prompt['type'] === 'target' && $prompt['options']->isNotEmpty()) {
        $pick = [
            'form' => 'act-form',
            'name' => $prompt['max'] > 1 ? 'targets[]' : 'target',
            'multi' => $prompt['max'] > 1,
            'max' => $prompt['max'],
            'options' => $prompt['options']->pluck('id')->all(),
            'selected' => array_values(array_map('intval', $prompt['selected'])),
        ];
    }
    $marks = $master['marks'] ?? ($prompt['marks'] ?? []);
    // On désigne toujours en cliquant directement sur la maison du joueur sur la carte (y compris en mode Table).
    $mapPick = $pick;
@endphp

@if ($wake)
    <span hidden data-wake></span>
@endif

<div class="game" data-map-phase="{{ $mapPhase }}" @if ($game->table_mode) data-table @endif @if ($dim) data-dim @endif @if ($dim && ($prompt['type'] ?? null) === 'sleep') data-asleep @endif>
    {{-- ===== La légende : où en est la partie, et ce que je dois faire ===== --}}
    <aside class="legend" aria-label="Légende de la partie">
        <section class="panel">
            <div class="flex items-start justify-between gap-3">
                <h1 class="cartouche-name">{{ $game->name }}</h1>
                <a href="{{ route('games.index') }}" class="btn btn-ghost btn-sm -mr-2 -mt-1 shrink-0" title="Toutes les parties" aria-label="Toutes les parties">
                    <x-icon name="arrow-left" />
                </a>
            </div>

            <div class="phase-line">
                @if ($game->isEnded())
                    <span class="flex items-center gap-2 text-lamp"><x-icon name="flag" class="size-6" />Partie terminée</span>
                @elseif ($game->isStarted())
                    @php [$phaseLabel, $phaseIcon] = $phaseNames[$game->phase] ?? ['', 'compass']; @endphp
                    <span class="flex items-center gap-2 {{ $game->phase === 'night' ? 'text-lamp' : 'text-paper' }}">
                        <x-icon :name="$phaseIcon" class="size-6" />{{ $phaseLabel }}
                    </span>
                    @if ($game->day_number)
                        <span class="text-label">· {{ in_array($game->phase, ['night', 'intro']) ? 'nuit' : 'jour' }} {{ $game->day_number }}</span>
                    @endif
                @else
                    <span class="flex items-center gap-2"><x-icon name="users" class="size-6" />En attente</span>
                    <span class="tabular text-label">· {{ $game->players->count() }}/{{ $game->max_players }}</span>
                @endif
            </div>

            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-label">
                @if ($game->auto_master)
                    <span class="badge"><x-icon name="robot" />Maître automatique</span>
                @else
                    <span class="badge"><img src="{{ $game->master->avatar_url }}" alt="" class="size-4 rounded-full object-cover">MJ : {{ $game->master->pseudo }}</span>
                @endif
                @if ($game->table_mode)
                    <span class="badge" title="Tous dans la même pièce, chacun sur son téléphone"><x-icon name="phone" />Table</span>
                @endif
                @if ($game->ghost_mode)
                    <span class="badge" title="Les joueurs éliminés voient tous les rôles"><x-icon name="ghost" />Fantômes</span>
                @endif
            </p>

            @if (! empty($master['step']))
                <ol class="steps" aria-label="Étape {{ $master['step']['number'] }} sur {{ $master['step']['total'] }}">
                    @for ($n = 1; $n <= $master['step']['total']; $n++)
                        <li data-state="{{ $n < $master['step']['number'] ? 'done' : ($n === $master['step']['number'] ? 'now' : 'todo') }}"></li>
                    @endfor
                </ol>
            @endif

            @if ($game->isEnded())
                <div class="mt-4 flex items-center gap-3 rounded-[5px] border border-lamp/50 bg-lamp/8 px-3 py-3">
                    <x-icon name="trophy" class="size-8 text-lamp" />
                    <div>
                        <p class="font-display text-xl font-bold uppercase leading-tight text-lamp">{{ $winner }}</p>
                        <p class="text-sm text-label">{{ in_array($game->winner, ['personne', 'maitre']) ? 'Fin de la partie.' : 'remporte la partie !' }}</p>
                    </div>
                </div>
            @endif

            {{-- Actions sur la partie --}}
            @php
                $actions = $canJoin || ($me && $game->isWaiting()) || ($isHost && ($game->isWaiting() || $game->isOngoing() || ($game->isEnded() && ! $nextGame))) || $canDelete;
            @endphp
            @if ($actions)
                <div class="mt-4 flex flex-wrap gap-2 border-t border-contour-soft pt-4">
                    @if ($canJoin)
                        <form method="POST" action="{{ route('games.join', $game) }}" class="flex-1">@csrf
                            <button class="btn btn-primary w-full"><x-icon name="house" />Rejoindre la partie</button>
                        </form>
                    @endif
                    @if ($isHost && $game->isWaiting())
                        @if ($canStartShort)
                            <a href="{{ route('games.composition.edit', ['game' => $game, 'lancer' => 1]) }}" class="btn btn-primary flex-1">
                                <x-icon name="dice" />Lancer avec {{ $game->players->count() }} joueurs
                            </a>
                        @else
                            <form method="POST" action="{{ route('games.start', $game) }}" class="flex-1">@csrf
                                <button class="btn btn-primary w-full" @disabled($game->players->count() < $game->max_players)
                                        title="{{ $game->players->count() < $game->max_players ? 'Il faut au moins '.config('loupgarou.min_players').' joueurs' : '' }}">
                                    <x-icon name="dice" />Lancer la partie
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('games.composition.edit', $game) }}" class="btn"><x-icon name="pencil" />Modifier les rôles</a>
                    @endif
                    @if ($isHost && $game->players->isNotEmpty())
                        <a href="{{ route('games.players.edit', $game) }}" class="btn btn-sm"><x-icon name="users" />Noms et photos</a>
                    @endif
                    @if ($isHost && $game->isEnded() && ! $nextGame)
                        <form method="POST" action="{{ route('games.relaunch', $game) }}" class="flex-1">@csrf
                            <button class="btn btn-primary w-full"><x-icon name="replay" />Relancer une partie</button>
                            <button class="btn mt-2 w-full" name="edit_roles" value="1"><x-icon name="pencil" />Relancer en changeant les rôles</button>
                        </form>
                    @endif
                    @if ($me && $game->isWaiting())
                        <form method="POST" action="{{ route('games.leave', $game) }}">@csrf
                            <button class="btn">Quitter</button>
                        </form>
                    @endif
                    @if ($isHost && $game->isOngoing())
                        <form method="POST" action="{{ route('games.master.end', $game) }}" onsubmit="return confirm('Arrêter la partie maintenant ?')">@csrf
                            <button class="btn btn-sm"><x-icon name="flag" />Arrêter</button>
                        </form>
                    @endif
                    @if ($canDelete)
                        <form method="POST" action="{{ route('games.destroy', $game) }}" onsubmit="return confirm('Supprimer définitivement cette partie ?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" title="Supprimer la partie"><x-icon name="trash" />Supprimer</button>
                        </form>
                    @endif
                </div>
            @endif
        </section>

        @if ($nextGame)
            {{-- Les écrans ouverts sur cette partie basculent tout seuls vers la nouvelle (voir resources/js/app.js). --}}
            <section class="panel panel-active" data-next-game="{{ $nextGame }}">
                <p class="font-semibold">Une nouvelle partie a été lancée avec les mêmes joueurs.</p>
                <a href="{{ $nextGame }}" class="btn btn-primary mt-3 w-full"><x-icon name="arrow-right" />Aller à la nouvelle partie</a>
            </section>
        @endif

        @if ($timer)
            @include('games._timer')
        @endif

        @if ($game->isWaiting())
            <section class="panel">
                @if ($isHost && $game->players->count() < $game->max_players)
                    <h2 class="prompt-title">Il manque {{ $game->max_players - $game->players->count() }} joueur(s)</h2>
                    <p class="prompt-help">
                        Attends que les {{ $game->max_players }} maisons soient habitées, ou lance dès {{ config('loupgarou.min_players') }} joueurs en retirant des rôles.
                        @if ($game->auto_master)
                            Ensuite, le site enchaîne tout seul la nuit, le débat et le vote.
                        @else
                            Ensuite, c'est toi qui réveilles chaque rôle ; les joueurs ne voient que leur carte et leurs choix.
                        @endif
                    </p>
                @elseif ($me)
                    <h2 class="prompt-title">Tu habites la maison n°{{ $me->number }}</h2>
                    <p class="prompt-help">La partie commence quand le maître du jeu la lance. Ton rôle te sera donné à ce moment-là.</p>
                @else
                    <h2 class="prompt-title">Le village se remplit</h2>
                    <p class="prompt-help">Rejoins la partie pour prendre une maison libre.</p>
                @endif
            </section>
            @include('games.play._composition')
        @elseif ($master)
            @include('games.play.master')
        @elseif ($player)
            @include('games.play.player')
        @else
            <section class="panel">
                <h2 class="prompt-title flex items-center gap-2"><x-icon name="eye" class="size-6" />Spectateur</h2>
                <p class="prompt-help">Tu regardes la partie sans y jouer : seules les annonces publiques s'affichent.</p>
            </section>
        @endif
    </aside>

    {{-- ===== La carte du village et ce qui se passe dessous ===== --}}
    <div class="min-w-0 space-y-5">
        @if ($game->table_mode && $game->isStarted() && ! $dim && ! $master)
            @include('games._village_list')
        @endif
        <div @class(['max-lg:hidden' => $game->table_mode && $game->isStarted() && ! ($player['fireflies'] ?? false) && ! $mapPick])>
        @include('games._map', [
            'phase' => $mapPhase,
            'pick' => $mapPick,
            'marks' => $marks,
            'notes' => $player['notes'] ?? false,
            'fireflies' => ($player['fireflies'] ?? false) ? $game->id.'-'.$game->day_number : null,
            // Le rôle d'un mort n'est montré que si la partie l'autorise ; tout est révélé à la fin.
            'roleOf' => fn ($p) => $game->isEnded() || ($game->reveal_dead_roles && ! $p->is_alive),
        ])
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            @include('games._events', ['events' => $events, 'reveal' => $master ? 'log' : ($player['ghost'] ?? false ? 'ghost' : null)])
            @if ($master)
                @include('games.play._master_roster')
            @elseif ($player && $player['ghost'])
                @include('games.play._ghost')
            @endif
        </div>

        @if ($recap)
            @include('games._recap')
        @endif
    </div>
</div>
