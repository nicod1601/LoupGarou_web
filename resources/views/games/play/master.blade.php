{{-- Pupitre du maître du jeu : il réveille les rôles et fait avancer la partie. --}}
@php
    $m = $master;
    $step = $m['step'];
@endphp

<div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
    <div class="space-y-6">

        {{-- ===== Ce qu'il faut faire maintenant ===== --}}
        @if ($game->isOngoing())
            <section class="panel border-gold/60 ring-1 ring-gold/30">
                <p class="text-xs uppercase tracking-widest text-gold">Pupitre du maître du jeu</p>

                @if ($step)
                    {{-- Nuit : un rôle est réveillé --}}
                    <p class="mt-1 text-xs text-mute">Étape {{ $step['number'] }} / {{ $step['total'] }}</p>
                    <h2 class="font-display text-2xl font-bold">{{ $step['def']['name'] }}</h2>
                    <p class="mt-3 rounded-lg border border-line bg-night/60 px-4 py-3 text-lg italic leading-snug">
                        « {{ $step['def']['wake'] }} »
                    </p>

                    <ul class="mt-4 space-y-2">
                        @foreach ($step['actors'] as $row)
                            @php $p = $row['player']; @endphp
                            <li class="flex items-center gap-3 rounded-lg border border-line bg-panel-2 px-3 py-2">
                                <img src="{{ $p->user->avatar_url }}" alt="" class="h-9 w-9 rounded-full border border-line object-cover">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">n°{{ $p->number }} {{ $p->user->pseudo }}
                                        <span class="font-normal text-mute">· {{ $p->role_icon }} {{ $p->role_label }}</span></p>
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
                    <p class="mt-2 text-xs text-mute">{{ $voted }} / {{ $m['vote']['voters']->count() }} joueur(s) ont voté.
                        En attente : {{ $m['vote']['voters']->reject(fn ($v) => $v['target'])->map(fn ($v) => $v['player']->user->pseudo)->implode(', ') ?: 'personne' }}.</p>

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
            <h2 class="font-display text-lg font-semibold text-gold">Les joueurs <span class="text-xs font-normal text-mute">— visible par toi seul</span></h2>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($m['roster'] as $row)
                    @php $p = $row['player']; @endphp
                    <li @class(['flex flex-wrap items-center gap-3 py-2', 'opacity-50' => ! $p->is_alive])>
                        <span class="seat-number !static !translate-x-0">{{ $p->number }}</span>
                        <img src="{{ $p->user->avatar_url }}" alt="" class="h-9 w-9 rounded-full border border-line object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $p->user->pseudo }} @unless ($p->is_alive) 💀 @endunless</p>
                            <p class="text-xs text-gold">{{ $p->role_icon }} {{ $p->role_label }}
                                @foreach ($row['tags'] as $tag)<span class="ml-1 text-mute">{{ $tag }}</span>@endforeach
                            </p>
                        </div>
                        @if ($game->isOngoing())
                            @if ($p->is_alive)
                                <form method="POST" action="{{ route('games.master.eliminate', $game) }}"
                                      onsubmit="return confirm('Éliminer {{ $p->user->pseudo }} ?')">@csrf
                                    <input type="hidden" name="player_id" value="{{ $p->id }}">
                                    <button class="btn btn-danger !px-2 !py-1 text-xs">Éliminer</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('games.master.revive', $game) }}">@csrf
                                    <input type="hidden" name="player_id" value="{{ $p->id }}">
                                    <button class="btn !px-2 !py-1 text-xs">Ressusciter</button>
                                </form>
                            @endif
                        @endif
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
        @include('games._events', ['events' => $events])
        @include('games.play._composition')
    </div>
</div>
