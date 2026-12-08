{{-- Légende du maître du jeu : son pupitre (il réveille les rôles et fait avancer la partie) et ses infos secrètes. --}}
@php
    $m = $master;
    $step = $m['step'];
@endphp

@if ($m['touch']->isNotEmpty())
    {{-- Mode Table : infos à donner en touchant les joueurs. Leur téléphone ne les affiche qu'après « C'est fait ». --}}
    <section class="panel border-lamp/70" aria-label="À toucher en silence">
        <h2 class="flex items-center gap-2 font-display text-lg font-bold uppercase tracking-[0.03em] text-lamp"><x-icon name="hand" class="size-5" />À toucher en silence</h2>
        <p class="hint !mt-1">Pendant que le village dort, fais le tour de la table et touche l'épaule de chacun. Valide ensuite : l'info apparaît en petit sous son rôle.</p>
        <ul class="mt-3 space-y-2">
            @foreach ($m['touch'] as $notice)
                <li class="flex items-center gap-3 rounded-[5px] border border-contour bg-sheet-2 px-3 py-2">
                    <span class="seat-number">{{ $notice['player']->number }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $notice['player']->display_name }}</p>
                        <p class="text-xs text-lamp">{{ $notice['master'] }}</p>
                    </div>
                    <form method="POST" action="{{ route('games.master.touched', $game) }}">@csrf
                        <input type="hidden" name="key" value="{{ $notice['key'] }}">
                        <button class="btn btn-primary btn-sm"><x-icon name="check" />C'est fait</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($game->isOngoing())
    <section class="panel panel-active">
        @if ($step)
            {{-- Nuit : un rôle est réveillé --}}
            <h2 class="prompt-title">{{ $step['def']['name'] }}</h2>
            <p class="tabular mt-1 text-sm text-label">Étape {{ $step['number'] }} sur {{ $step['total'] }}</p>
            <p class="mt-3 rounded-[5px] bg-ink/70 px-3 py-2.5 text-base italic leading-snug">« {{ $step['def']['wake'] }} »</p>

            <ul class="mt-4 space-y-2">
                @if ($step['actors']->isEmpty())
                    <li class="text-sm text-label">Personne ne joue ce rôle cette nuit : appelle-le quand même, puis passe à la suite.</li>
                @endif
                @foreach ($step['actors'] as $row)
                    @php $p = $row['player']; @endphp
                    <li class="flex items-center gap-3 rounded-[5px] border border-contour bg-sheet-2 px-3 py-2">
                        <x-role-icon :role="$p->role" class="size-9" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">n°{{ $p->number }} {{ $p->display_name }}</p>
                            @if ($row['summary'])
                                <p class="text-xs text-lamp">{{ $row['summary'] }}</p>
                            @endif
                        </div>
                        @switch($row['state'])
                            @case('waiting') <span class="badge badge-mark"><x-icon name="hourglass" />réfléchit</span> @break
                            @case('done') <span class="badge badge-ok"><x-icon name="check" />a joué</span> @break
                            @case('touch') <span class="badge badge-lamp" title="Il dort tant que tu ne l'as pas touché"><x-icon name="hand" />à toucher</span> @break
                            @case('dead') <span class="badge" title="Fais semblant de le réveiller"><x-icon name="grave" />mort</span> @break
                            @default <span class="badge">rien à faire</span>
                        @endswitch
                    </li>
                @endforeach
            </ul>

            @if ($step['key'] === 'loups')
                <form method="POST" action="{{ route('games.master.victim', $game) }}" data-form="victim-{{ $game->day_number }}" class="mt-4 space-y-2">
                    @csrf
                    <label for="forced-victim" class="label">Victime des loups</label>
                    <select id="forced-victim" name="player_id" class="input">
                        <option value="">Laisser les loups décider (tirage au sort si égalité)</option>
                        @foreach ($step['extra']['candidates'] as $c)
                            <option value="{{ $c->id }}" @selected($step['extra']['forced'] === $c->id)>Imposer n°{{ $c->number }} {{ $c->display_name }}</option>
                        @endforeach
                    </select>
                    <button class="btn w-full">Appliquer</button>
                    <p class="hint">Les votes des loups apparaissent en rouge sur les maisons.</p>
                </form>
            @endif

            @if ($step['key'] === 'sorciere')
                <p class="mt-3 text-sm text-label">
                    Victime(s) montrée(s) à la sorcière :
                    {{ $step['extra']['victims']->map(fn ($v) => 'n°'.$v->number.' '.$v->display_name)->implode(', ') ?: 'personne' }}
                    · potion de vie {{ $step['extra']['potions']['life'] ? 'dispo' : 'utilisée' }}
                    · potion de mort {{ $step['extra']['potions']['death'] ? 'dispo' : 'utilisée' }}.
                </p>
            @endif
            @if (! empty($step['extra']['note']))
                <p class="mt-3 text-sm text-label">{{ $step['extra']['note'] }}</p>
            @endif

            <form method="POST" action="{{ route('games.master.next', $game) }}" class="mt-5"
                  @if ($step['pending'] > 0) onsubmit="return confirm('{{ $step['pending'] }} joueur(s) n\'ont pas encore joué. Passer quand même ?')" @endif>
                @csrf
                <input type="hidden" name="expected" value="{{ $step['number'] - 1 }}">
                <p class="mb-2 text-sm italic text-label">« {{ $step['def']['sleep'] }} »</p>
                <button @class(['btn btn-block', 'btn-primary' => $step['pending'] === 0])>
                    @if ($step['pending'] > 0)
                        Passer quand même ({{ $step['pending'] }} en attente)
                    @elseif ($step['upcoming'])
                        Étape suivante : {{ $step['upcoming'] }}<x-icon name="arrow-right" />
                    @else
                        <x-icon name="sun" />Le village se réveille
                    @endif
                </button>
            </form>

        @elseif ($m['phase'] === 'election')
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="trophy" class="size-6 text-lamp" />Candidatures</h2>
            <p class="prompt-help">{{ $m['say'] }}</p>
            <ul class="mt-4 space-y-1">
                @forelse ($m['election']['candidates'] as $candidate)
                    <li class="font-display font-bold uppercase">n°{{ $candidate->number }} {{ $candidate->display_name }}</li>
                @empty
                    <li class="text-sm text-label">Personne ne se présente pour l'instant.</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('games.master.election.vote', $game) }}" class="mt-4"
                  @if ($m['election']['candidates']->isEmpty()) onsubmit="return confirm('Personne ne se présente : continuer sans maire ?')" @endif>
                @csrf
                <button @class(['btn btn-block', 'btn-primary' => $m['election']['candidates']->isNotEmpty()])>
                    {{ $m['election']['candidates']->isEmpty() ? 'Continuer sans maire' : 'Clore les candidatures et faire voter' }}
                </button>
            </form>

        @elseif ($m['phase'] === 'mayor')
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="trophy" class="size-6 text-lamp" />Élection du maire</h2>
            <p class="prompt-help">{{ $m['say'] }}</p>
            <ul class="mt-4 space-y-1">
                @foreach ($m['election']['candidates'] as $row)
                    <li class="flex items-baseline justify-between gap-3">
                        <span class="font-display truncate font-bold uppercase">n°{{ $row['player']->number }} {{ $row['player']->display_name }}</span>
                        <span class="font-display tabular shrink-0 font-bold text-mark">{{ $row['votes'] }}</span>
                    </li>
                @endforeach
            </ul>
            @php $voted = $m['election']['voters']->filter(fn ($v) => $v['target_player'])->count(); @endphp
            <details class="mt-3 text-sm" data-keep="master-mayor-voters">
                <summary class="cursor-pointer text-label">{{ $voted }} / {{ $m['election']['voters']->count() }} joueur(s) ont voté · détail</summary>
                <ul class="mt-2 divide-y divide-contour-soft">
                    @foreach ($m['election']['voters'] as $v)
                        <li class="flex items-center justify-between gap-3 py-1.5">
                            <span class="truncate">n°{{ $v['player']->number }} {{ $v['player']->display_name }}</span>
                            @if ($v['target_player'])
                                <span class="shrink-0 text-lamp">→ n°{{ $v['target_player']->number }} {{ $v['target_player']->display_name }}</span>
                            @else
                                <span class="shrink-0 text-label">n'a pas voté</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>

            @php $leaders = $m['election']['leaders']; @endphp
            <div class="mt-4 grid gap-2">
                @if ($leaders->count() > 1)
                    <p class="text-sm text-label">Égalité en tête : à toi de désigner le maire.</p>
                @endif
                @forelse ($leaders as $leader)
                    <form method="POST" action="{{ route('games.master.mayor', $game) }}">@csrf
                        <input type="hidden" name="player_id" value="{{ $leader->id }}">
                        <button class="btn btn-primary btn-block">Valider : n°{{ $leader->number }} {{ $leader->display_name }} est maire</button>
                    </form>
                @empty
                    <form method="POST" action="{{ route('games.master.mayor', $game) }}">@csrf
                        <button class="btn w-full">Continuer sans maire</button>
                    </form>
                @endforelse
            </div>

        @elseif ($m['phase'] === 'vote')
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="ballot" class="size-6 text-lamp" />Vote du village</h2>
            <p class="prompt-help">{{ $m['say'] }}</p>
            @include('games.play._timer_controls')

            @php $voted = $m['vote']['voters']->filter(fn ($v) => $v['target'])->count(); $top = $m['vote']['tally']->max('votes') ?: 1; @endphp
            {{-- Le décompte se lit à la taille du nom : le plus visé s'écrit le plus gros. --}}
            <ul class="mt-4 space-y-1">
                @forelse ($m['vote']['tally'] as $row)
                    <li class="flex items-baseline justify-between gap-3">
                        <span class="font-display truncate font-bold uppercase leading-tight" style="font-size: {{ round(0.95 + 0.9 * $row['votes'] / $top, 2) }}rem">
                            n°{{ $row['player']->number }} {{ $row['player']->display_name }}
                            @if ($m['vote']['raven'] === $row['player']->id)<span class="text-xs font-normal normal-case text-label">(+2 du corbeau)</span>@endif
                        </span>
                        <span class="font-display tabular shrink-0 font-bold text-mark">{{ $row['votes'] }}</span>
                    </li>
                @empty
                    <li class="text-sm text-label">Aucun vote pour l'instant.</li>
                @endforelse
            </ul>
            <details class="mt-3 text-sm" data-keep="master-voters">
                <summary class="cursor-pointer text-label">{{ $voted }} / {{ $m['vote']['voters']->count() }} joueur(s) ont voté · détail</summary>
                <ul class="mt-2 divide-y divide-contour-soft">
                    @foreach ($m['vote']['voters'] as $v)
                        <li class="flex items-center justify-between gap-3 py-1.5">
                            <span class="truncate">n°{{ $v['player']->number }} {{ $v['player']->display_name }}@if ($m['vote']['mayor'] === $v['player']->id) <span class="text-label">(maire, voix double)</span>@endif</span>
                            @if ($v['target_player'])
                                <span class="shrink-0 text-lamp">→ n°{{ $v['target_player']->number }} {{ $v['target_player']->display_name }}</span>
                            @else
                                <span class="shrink-0 text-label">n'a pas voté</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>

            <form method="POST" action="{{ route('games.master.close', $game) }}" class="mt-4">@csrf
                <button class="btn btn-primary btn-block">Clore le vote</button>
            </form>

        @elseif ($m['phase'] === 'tie')
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="scale" class="size-6 text-lamp" />Égalité</h2>
            <p class="prompt-help">{{ $m['say'] }}</p>
            <div class="mt-4 grid gap-2">
                @foreach ($m['tie'] as $p)
                    <form method="POST" action="{{ route('games.master.tie', $game) }}">@csrf
                        <input type="hidden" name="player_id" value="{{ $p->id }}">
                        <button class="btn btn-danger w-full">Éliminer n°{{ $p->number }} {{ $p->display_name }}</button>
                    </form>
                @endforeach
                <form method="POST" action="{{ route('games.master.tie', $game) }}">@csrf
                    <button class="btn w-full">Personne n'est éliminé</button>
                </form>
            </div>

        @elseif ($m['phase'] === 'hunter')
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="bow" class="size-6 text-lamp" />Le chasseur tire</h2>
            <p class="prompt-help">
                {{ $m['say'] }}
                @if ($m['hunter']) (n°{{ $m['hunter']->number }} {{ $m['hunter']->display_name }}) @endif
            </p>
            <form method="POST" action="{{ route('games.master.hunter', $game) }}" class="mt-4">@csrf
                <button class="btn w-full">Le chasseur ne tire pas</button>
            </form>

        @elseif ($m['next'])
            <h2 class="prompt-title flex items-center gap-2">
                <x-icon :name="$m['phase'] === 'day' ? 'sun' : 'dawn'" class="size-6 text-lamp" />{{ $m['phase'] === 'day' ? 'Jour '.$game->day_number : 'Le village est éveillé' }}
            </h2>
            <p class="mt-3 rounded-[5px] bg-ink/70 px-3 py-2.5 italic">« {{ $m['say'] }} »</p>
            @if ($m['phase'] === 'day')
                @include('games.play._timer_controls')
            @endif
            <form method="POST" action="{{ route($m['next']['route'], $game) }}" class="mt-4">@csrf
                <button class="btn btn-primary btn-block">@isset($m['next']['icon'])<x-icon :name="$m['next']['icon']" />@endisset{{ $m['next']['label'] }}</button>
            </form>
        @endif
    </section>
@endif

{{-- Tout ce que le maître sait : couple, infecté, envoûtés… (masqué par défaut) --}}
<section class="panel" data-reveal="summary" data-revealed="false">
    <div class="flex items-center justify-between gap-3">
        <h2 class="section-title flex items-center gap-2"><x-icon name="lock" class="size-4" />Infos secrètes</h2>
        @if ($game->table_mode)
            <button type="button" class="btn btn-sm peek" data-reveal-peek="summary" aria-pressed="false"><x-icon name="eye" />Maintiens</button>
        @else
            <button type="button" class="btn btn-sm" data-reveal-toggle="summary" data-show="Afficher" data-hide="Masquer" aria-pressed="false">Afficher</button>
        @endif
    </div>
    <p data-mask class="mt-3 text-sm text-label">Loups, couple, infecté, envoûtés, protégé… Affiche-les quand personne ne regarde ton écran.</p>
    <div data-secret class="mt-3 space-y-3">
        @include('games.play._secrets', ['secrets' => $m['secrets']])
    </div>
</section>
