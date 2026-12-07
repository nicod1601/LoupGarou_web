{{-- Pupitre du maître du jeu : il réveille les rôles et fait avancer la partie. --}}
@php
    $m = $master;
    $step = $m['step'];
@endphp

<div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
    <div class="space-y-6">

        {{-- ===== Ce qu'il faut faire maintenant ===== --}}
        @if ($game->isOngoing())
            <section class="panel panel-active">
                <p class="text-xs uppercase tracking-widest text-gold">Pupitre du maître du jeu</p>

                @if ($step)
                    {{-- Nuit : un rôle est réveillé --}}
                    <p class="mt-1 text-xs text-mute">Étape {{ $step['number'] }} / {{ $step['total'] }}</p>
                    <h2 class="font-display text-2xl font-bold">{{ $step['def']['name'] }}</h2>
                    <p class="mt-3 rounded-lg border border-line bg-night/60 px-4 py-3 text-base italic leading-snug sm:text-lg">
                        « {{ $step['def']['wake'] }} »
                    </p>

                    <ul class="mt-4 space-y-2">
                        @foreach ($step['actors'] as $row)
                            @php $p = $row['player']; @endphp
                            <li class="flex items-center gap-3 rounded-lg border border-line bg-panel-2 px-3 py-2">
                                <x-role-icon :role="$p->role" class="size-10" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">n°{{ $p->number }} {{ $p->user->pseudo }}
                                        <span class="font-normal text-mute">· {{ $p->role_label }}</span></p>
                                    @if ($row['summary'])
                                        <p class="text-xs text-gold">{{ $row['summary'] }}</p>
                                    @endif
                                </div>
                                @switch($row['state'])
                                    @case('waiting') <span class="badge border-blood/50 text-red-300">⏳ réfléchit</span> @break
                                    @case('done') <span class="badge border-emerald-500/40 text-emerald-300">✅ a joué</span> @break
                                    @case('dead') <span class="badge">💀 mort : fais semblant</span> @break
                                    @default <span class="badge">aucune action</span>
                                @endswitch
                            </li>
                        @endforeach
                    </ul>

                    @if ($step['key'] === 'loups')
                        <div class="mt-4 rounded-lg border border-line bg-panel-2 p-3 text-sm">
                            <p class="font-semibold">Votes des loups</p>
                            @forelse ($step['extra']['tally'] as $row)
                                <p class="text-mute">n°{{ $row['player']->number }} {{ $row['player']->user->pseudo }} — {{ $row['votes'] }} voix</p>
                            @empty
                                <p class="text-mute">Aucun vote pour l'instant.</p>
                            @endforelse

                            <form method="POST" action="{{ route('games.master.victim', $game) }}" class="mt-3 flex flex-wrap items-center gap-2">
                                @csrf
                                <select name="player_id" class="input !w-auto flex-1">
                                    <option value="">Laisser les loups décider (tirage au sort si égalité)</option>
                                    @foreach ($step['extra']['candidates'] as $c)
                                        <option value="{{ $c->id }}" @selected($step['extra']['forced'] === $c->id)>Imposer n°{{ $c->number }} {{ $c->user->pseudo }}</option>
                                    @endforeach
                                </select>
                                <button class="btn">Appliquer</button>
                            </form>
                        </div>
                    @endif

                    @if ($step['key'] === 'sorciere')
                        <p class="mt-3 text-sm text-mute">
                            Victime(s) montrée(s) à la sorcière :
                            {{ $step['extra']['victims']->map(fn ($v) => 'n°'.$v->number.' '.$v->user->pseudo)->implode(', ') ?: 'personne' }}
                            · potion de vie {{ $step['extra']['potions']['life'] ? 'dispo' : 'utilisée' }}
                            · potion de mort {{ $step['extra']['potions']['death'] ? 'dispo' : 'utilisée' }}.
                        </p>
                    @endif
                    @if (! empty($step['extra']['note']))
                        <p class="mt-3 text-sm text-mute">{{ $step['extra']['note'] }}</p>
                    @endif

                    <form method="POST" action="{{ route('games.master.next', $game) }}" class="mt-5"
                          @if ($step['pending'] > 0) onsubmit="return confirm('{{ $step['pending'] }} joueur(s) n\'ont pas encore joué. Passer quand même ?')" @endif>
                        @csrf
                        <input type="hidden" name="expected" value="{{ $step['number'] - 1 }}">
                        <p class="mb-2 text-sm italic text-mute">« {{ $step['def']['sleep'] }} »</p>
                        <button @class(['btn w-full py-3 text-base', 'btn-primary' => $step['pending'] === 0])>
                            @if ($step['pending'] > 0)
                                Passer quand même ({{ $step['pending'] }} en attente)
                            @elseif ($step['upcoming'])
                                Étape suivante : {{ $step['upcoming'] }} →
                            @else
                                ☀️ Le village se réveille
                            @endif
                        </button>
                    </form>

                @elseif ($m['phase'] === 'vote')
                    <h2 class="mt-1 font-display text-2xl font-bold">🗳️ Vote du village</h2>
                    <p class="mt-1 text-sm text-mute">{{ $m['say'] }}</p>

                    <ul class="mt-4 space-y-1 text-sm">
                        @forelse ($m['vote']['tally'] as $row)
                            <li class="flex items-center justify-between rounded-lg border border-line bg-panel-2 px-3 py-2">
                                <span>n°{{ $row['player']->number }} {{ $row['player']->user->pseudo }}
                                    @if ($m['vote']['raven'] === $row['player']->id)<span class="text-xs text-mute">(+2 du corbeau)</span>@endif</span>
                                <span class="badge">{{ $row['votes'] }} voix</span>
                            </li>
                        @empty
                            <li class="text-mute">Aucun vote pour l'instant.</li>
                        @endforelse
                    </ul>
                    @php $voted = $m['vote']['voters']->filter(fn ($v) => $v['target'])->count(); @endphp
                    <p class="mt-3 text-xs text-mute">{{ $voted }} / {{ $m['vote']['voters']->count() }} joueur(s) ont voté.</p>
                    <ul class="mt-2 divide-y divide-line/60 rounded-lg border border-line bg-night/40 text-sm">
                        @foreach ($m['vote']['voters'] as $v)
                            <li class="flex items-center justify-between gap-3 px-3 py-1.5">
                                <span class="truncate">n°{{ $v['player']->number }} {{ $v['player']->user->pseudo }}</span>
                                @if ($v['target_player'])
                                    <span class="shrink-0 text-gold">→ n°{{ $v['target_player']->number }} {{ $v['target_player']->user->pseudo }}</span>
                                @else
                                    <span class="shrink-0 text-mute">n'a pas voté</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <form method="POST" action="{{ route('games.master.close', $game) }}" class="mt-4">@csrf
                        <button class="btn btn-primary w-full py-3 text-base">Clore le vote</button>
                    </form>

                @elseif ($m['phase'] === 'tie')
                    <h2 class="mt-1 font-display text-2xl font-bold">⚖️ Égalité</h2>
                    <p class="mt-1 text-sm text-mute">{{ $m['say'] }}</p>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($m['tie'] as $p)
                            <form method="POST" action="{{ route('games.master.tie', $game) }}">@csrf
                                <input type="hidden" name="player_id" value="{{ $p->id }}">
                                <button class="btn btn-danger w-full">Éliminer n°{{ $p->number }} {{ $p->user->pseudo }}</button>
                            </form>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('games.master.tie', $game) }}" class="mt-3">@csrf
                        <button class="btn w-full">Personne n'est éliminé</button>
                    </form>

                @elseif ($m['phase'] === 'hunter')
                    <h2 class="mt-1 font-display text-2xl font-bold">🏹 Le chasseur tire</h2>
                    <p class="mt-1 text-sm text-mute">
                        {{ $m['say'] }}
                        @if ($m['hunter']) (n°{{ $m['hunter']->number }} {{ $m['hunter']->user->pseudo }}) @endif
                    </p>
                    <form method="POST" action="{{ route('games.master.hunter', $game) }}" class="mt-4">@csrf
                        <button class="btn w-full">Le chasseur ne tire pas</button>
                    </form>

                @elseif ($m['next'])
                    <h2 class="mt-1 font-display text-2xl font-bold">
                        {{ $m['phase'] === 'day' ? '☀️ Jour '.$game->day_number : '🏡 Le village est éveillé' }}
                    </h2>
                    <p class="mt-3 rounded-lg border border-line bg-night/60 px-4 py-3 italic">« {{ $m['say'] }} »</p>
                    <form method="POST" action="{{ route($m['next']['route'], $game) }}" class="mt-4">@csrf
                        <button class="btn btn-primary w-full py-3 text-base">{{ $m['next']['label'] }}</button>
                    </form>
                @endif
            </section>
        @endif

        {{-- ===== Les joueurs et leurs rôles (secret) ===== --}}
        <section class="panel">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="section-title">Les joueurs <span class="text-xs font-normal text-mute">— visible par toi seul</span></h2>
                <button type="button" class="btn btn-sm" data-reveal-all data-show="Tout afficher" data-hide="Tout masquer" aria-pressed="false">Tout afficher</button>
            </div>
            <p class="mt-1 text-xs text-mute">Les rôles sont masqués par défaut : affiche ceux que tu veux consulter, un par un ou tous à la fois.</p>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($m['roster'] as $row)
                    @php $p = $row['player']; @endphp
                    <li data-reveal="p{{ $p->id }}" data-revealed="false" @class(['flex flex-wrap items-center gap-3 py-2', 'opacity-50' => ! $p->is_alive])>
                        <span class="seat-number !static !translate-x-0">{{ $p->number }}</span>
                        <img src="{{ $p->user->avatar_url }}" alt="" class="size-9 rounded-full border border-line object-cover">
                        <span data-secret><x-role-icon :role="$p->role" class="size-9" /></span>
                        <span data-mask><x-role-icon role="inconnu" class="size-9 opacity-50 grayscale" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $p->user->pseudo }} @unless ($p->is_alive) 💀 @endunless</p>
                            <p data-secret class="text-xs text-gold">{{ $p->role_label }}
                                @foreach ($row['tags'] as $tag)
                                    <span class="ml-1 inline-flex items-center gap-1 align-middle text-mute"><x-role-icon :role="$tag['role']" class="size-4" />{{ $tag['label'] }}</span>
                                @endforeach
                            </p>
                            <p data-mask class="text-xs text-mute">Rôle masqué</p>
                        </div>
                        <div class="flex w-full items-center justify-end gap-2 sm:w-auto">
                        <button type="button" class="btn btn-sm" data-reveal-toggle="p{{ $p->id }}" data-show="Voir" data-hide="Masquer" aria-pressed="false">Voir</button>
                        @if ($game->isOngoing())
                            @if ($p->is_alive)
                                <form method="POST" action="{{ route('games.master.eliminate', $game) }}"
                                      onsubmit="return confirm('Éliminer {{ $p->user->pseudo }} ?')">@csrf
                                    <input type="hidden" name="player_id" value="{{ $p->id }}">
                                    <button class="btn btn-danger btn-sm">Éliminer</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('games.master.revive', $game) }}">@csrf
                                    <input type="hidden" name="player_id" value="{{ $p->id }}">
                                    <button class="btn btn-sm">Ressusciter</button>
                                </form>
                            @endif
                        @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-mute">
                Rôles gérés à la voix (pas d'écran dédié) : petite fille, servante dévouée, juge bègue, chevalier à l'épée rouillée, comédien.
                Utilise « Éliminer / Ressusciter » pour appliquer leurs effets.
            </p>
        </section>
    </div>

    <div class="space-y-6">
        {{-- ===== Tout ce que le maître sait : couple, infecté, envoûtés… (masqué par défaut) ===== --}}
        <section class="panel" data-reveal="summary" data-revealed="false">
            <div class="flex items-center justify-between gap-3">
                <h2 class="section-title">Infos secrètes</h2>
                <button type="button" class="btn btn-sm" data-reveal-toggle="summary" data-show="Afficher" data-hide="Masquer" aria-pressed="false">Afficher</button>
            </div>

            <p data-mask class="mt-3 text-sm text-mute">
                Loups, couple, infecté, envoûtés, protégé… Affiche-les quand personne ne regarde ton écran.
            </p>

            <div data-secret class="mt-3 space-y-3">
                @forelse ($m['secrets']['groups'] as $group)
                    <div class="rounded-xl border border-line bg-panel-2 p-3">
                        <p class="flex items-center gap-2 text-sm font-semibold text-gold">
                            <x-role-icon :role="$group['role']" class="size-7" /> {{ $group['title'] }}
                        </p>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($group['players'] as $gp)
                                <li @class(['flex items-center gap-2', 'text-mute line-through' => ! $gp->is_alive])>
                                    <span class="seat-number !static !translate-x-0 !h-6 !min-w-6 !text-xs">{{ $gp->number }}</span>
                                    <span class="min-w-0 truncate">{{ $gp->user->pseudo }}</span>
                                    <span class="shrink-0 text-xs text-mute">{{ $gp->role_label }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($group['note'])
                            <p class="mt-2 text-xs text-mute">{{ $group['note'] }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-mute">Rien de particulier pour l'instant.</p>
                @endforelse

                @foreach ($m['secrets']['notes'] as $note)
                    <p class="flex items-start gap-2 text-sm text-mute">
                        <x-role-icon :role="$note['role']" class="mt-0.5 size-6" />
                        <span class="min-w-0 flex-1">{{ $note['text'] }}</span>
                    </p>
                @endforeach
            </div>
        </section>

        @include('games._events', ['events' => $events])
        @include('games.play._composition')
    </div>
</div>
