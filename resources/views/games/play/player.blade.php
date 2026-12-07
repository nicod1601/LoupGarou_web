{{-- Écran d'un joueur : son profil (rôle + explication), puis son choix quand c'est son tour. --}}
@php $prompt = $player['prompt']; $role = $rolesConfig[$me->role] ?? []; $teamKey = $role['team'] ?? 'village'; @endphp

@php $hide = $player['hideRole']; @endphp

@if ($player['attention'])
    {{-- Une action attend ce joueur : resources/js/app.js le prévient (vibration le jour, titre de l'onglet). --}}
    <span hidden data-attention="{{ $player['attention']['key'] }}" data-attention-night="{{ $player['attention']['night'] ? '1' : '0' }}"></span>
@endif

<div class="mx-auto max-w-xl space-y-5">
    {{-- Carte et infos secrètes : cachées tant que le joueur ne maintient pas la carte appuyée. --}}
    <div class="space-y-5" @if ($hide) data-hold @endif>
    {{-- Profil --}}
    <section class="role-card" data-team="{{ $teamKey }}" @if (! $me->is_alive) style="filter: grayscale(.7); opacity: .8" @endif
             @if ($hide) data-hold-trigger tabindex="0" role="button" aria-label="Maintenir appuyé pour voir ton rôle" @endif>
        <div class="flex items-center justify-center gap-3">
            <img src="{{ $me->user->avatar_url }}" alt="" class="h-12 w-12 rounded-full border border-line object-cover">
            <div class="text-left">
                <p class="font-semibold">{{ $me->user->pseudo }}</p>
                <p class="text-xs text-mute">Joueur n°{{ $me->number }} ·
                    @if ($me->is_alive) <span class="text-emerald-300">en vie</span> @else <span class="text-red-300">éliminé</span> @endif
                </p>
            </div>
        </div>

        @if ($hide)
            <div data-hold-mask>
                <x-role-icon role="inconnu" class="role-card-image mt-5" />
                <p class="mt-3 font-display text-xl font-bold text-gold sm:text-2xl">Maintiens appuyé pour voir ton rôle</p>
                <p class="mx-auto mt-2 max-w-sm text-xs text-mute">Ta carte et tes infos secrètes se cachent dès que tu relâches : personne ne peut les lire par-dessus ton épaule.</p>
            </div>
        @endif

        <div @if ($hide) data-hold-secret @endif>
            <x-role-icon :role="$me->role" class="role-card-image mt-5" />
            <p class="mt-3 text-sm text-mute">Ton rôle</p>
            <h2 class="font-display text-3xl font-bold text-gold sm:text-4xl">{{ $me->role_label }}</h2>
            @if ($player['team'])
                <p class="mt-2"><span class="team-pill">{{ $player['team'] }}</span></p>
            @endif
            <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed">{{ $role['description'] ?? '' }}</p>
            @if ($player['manual'])
                <p class="mx-auto mt-3 max-w-sm rounded-lg border border-line bg-panel-2 px-3 py-2 text-xs text-mute">
                    Ce rôle est géré à la voix : le maître du jeu te dira quand et comment l'utiliser.
                </p>
            @endif
        </div>
    </section>

    {{-- Infos secrètes --}}
    @if (count($player['info']))
        <section class="panel space-y-2 border-gold/30 text-sm" @if ($hide) data-hold-secret @endif>
            @foreach ($player['info'] as $line)
                <p class="flex items-start gap-2.5">
                    @if (isset($line['role']))
                        <x-role-icon :role="$line['role']" class="mt-0.5 size-7" />
                    @else
                        <span class="inline-flex size-7 shrink-0 items-center justify-center">{{ $line['icon'] ?? '' }}</span>
                    @endif
                    <span class="min-w-0 flex-1 pt-0.5">{{ $line['text'] }}</span>
                </p>
            @endforeach
        </section>
    @endif
    </div>

    {{-- À toi de jouer --}}
    @include('games.play._prompt', ['prompt' => $prompt])

    {{-- Lucioles (maître automatique) : tout le monde clique la nuit, pour cacher ceux qui jouent leur rôle. --}}
    @if ($player['fireflies'])
        <section class="panel" data-fireflies="{{ $game->id }}-{{ $game->day_number }}">
            <div class="flex items-center justify-between gap-3">
                <h3 class="section-title">✨ Attrape les lucioles</h3>
                <span class="text-sm text-mute"><span data-firefly-score>0</span> attrapée(s)</span>
            </div>
            <div class="firefly-area mt-3" data-firefly-area aria-label="Clique les lucioles quand elles apparaissent"></div>
        </section>
    @endif

    {{-- Mode fantôme : un mort voit tous les rôles et les secrets du maître (masqués par défaut). --}}
    @if ($player['ghost'])
        <section class="panel border-mute/40" data-reveal="ghost" data-revealed="false">
            <div class="flex items-center justify-between gap-3">
                <h2 class="section-title">👻 Mode fantôme</h2>
                <button type="button" class="btn btn-sm" data-reveal-toggle="ghost" data-show="Tout voir" data-hide="Masquer" aria-pressed="false">Tout voir</button>
            </div>
            <p data-mask class="mt-3 text-sm text-mute">Tu es éliminé : tu peux voir tous les rôles et les secrets du maître du jeu. Affiche-les quand personne ne regarde ton écran, et ne révèle rien !</p>
            <div data-secret class="mt-3 space-y-3">
                <ul class="divide-y divide-line rounded-xl border border-line bg-panel-2 px-3">
                    @foreach ($game->players as $gp)
                        <li @class(['flex items-center gap-3 py-2', 'opacity-50' => ! $gp->is_alive])>
                            <span class="seat-number !static !translate-x-0 !h-6 !min-w-6 !text-xs">{{ $gp->number }}</span>
                            <x-role-icon :role="$gp->role" class="size-8" />
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $gp->user->pseudo }} @unless ($gp->is_alive) 💀 @endunless</span>
                            <span class="shrink-0 text-xs text-gold">{{ $gp->role_label }}</span>
                        </li>
                    @endforeach
                </ul>
                @include('games.play._secrets', ['secrets' => $player['secrets']])
            </div>
        </section>
    @endif

    {{-- Annonces du village --}}
    <details class="panel" data-keep="events" @if (in_array($prompt['type'], ['wait', 'dead', 'ended'])) open @endif>
        <summary class="section-title cursor-pointer py-1">Annonces du village</summary>
        @if ($events->isEmpty())
            <p class="mt-3 text-sm text-mute">Rien pour l'instant.</p>
        @else
            <ul class="mt-3 max-h-72 space-y-2 overflow-y-auto pr-1 text-sm">
                @foreach ($events as $event)
                    <li @class([
                        'rounded-lg border px-3 py-2',
                        'border-line bg-panel-2' => $event->visibility === 'public',
                        'border-gold/40 bg-gold/5 text-gold' => $event->visibility === 'master',
                        'border-blood/40 bg-blood/10 text-red-200' => $event->visibility === 'player',
                    ])>
                        @if ($event->day_number > 0)<span class="mr-1 text-xs text-mute">J{{ $event->day_number }}</span>@endif
                        @if ($event->visibility === 'master')<span class="mr-1 text-xs">🔒 secret</span>@endif
                        {{ $event->message }}
                    </li>
                @endforeach
            </ul>
        @endif
    </details>

    {{-- Les joueurs --}}
    <details class="panel" data-keep="players">
        <summary class="section-title cursor-pointer py-1">Les joueurs</summary>
        @if ($player['notes'])
            <p class="mt-2 text-xs text-mute">Touche ✎ sur un joueur pour noter tes soupçons (🐺 suspect, 😇 innocent, ❓ doute). Tes notes restent sur cet appareil, personne d'autre ne les voit.</p>
        @endif
        <div class="seat-grid">
            @foreach ($seats as $seat)
                @include('games._seat', ['seat' => $seat, 'showRole' => $game->isEnded(), 'notes' => $player['notes']])
            @endforeach
        </div>
    </details>
</div>
