{{-- Écran d'un joueur : son profil (rôle + explication), puis son choix quand c'est son tour. --}}
@php $prompt = $player['prompt']; $role = $rolesConfig[$me->role] ?? []; $teamKey = $role['team'] ?? 'village'; @endphp

<div class="mx-auto max-w-xl space-y-5">
    {{-- Profil --}}
    <section class="role-card" data-team="{{ $teamKey }}" @if (! $me->is_alive) style="filter: grayscale(.7); opacity: .8" @endif>
        <div class="flex items-center justify-center gap-3">
            <img src="{{ $me->user->avatar_url }}" alt="" class="h-12 w-12 rounded-full border border-line object-cover">
            <div class="text-left">
                <p class="font-semibold">{{ $me->user->pseudo }}</p>
                <p class="text-xs text-mute">Joueur n°{{ $me->number }} ·
                    @if ($me->is_alive) <span class="text-emerald-300">en vie</span> @else <span class="text-red-300">éliminé</span> @endif
                </p>
            </div>
        </div>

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
    </section>

    {{-- Infos secrètes --}}
    @if (count($player['info']))
        <section class="panel space-y-2 border-gold/30 text-sm">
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

    {{-- À toi de jouer --}}
    @include('games.play._prompt', ['prompt' => $prompt])

    {{-- Annonces du village --}}
    <details class="panel" @if (in_array($prompt['type'], ['wait', 'dead', 'ended'])) open @endif>
        <summary class="section-title cursor-pointer py-1">Annonces du village</summary>
        @if ($events->isEmpty())
            <p class="mt-3 text-sm text-mute">Rien pour l'instant.</p>
        @else
            <ul class="mt-3 max-h-72 space-y-2 overflow-y-auto pr-1 text-sm">
                @foreach ($events as $event)
                    <li @class([
                        'rounded-lg border px-3 py-2',
                        'border-line bg-panel-2' => $event->visibility === 'public',
                        'border-blood/40 bg-blood/10 text-red-200' => $event->visibility === 'player',
                    ])>
                        @if ($event->day_number > 0)<span class="mr-1 text-xs text-mute">J{{ $event->day_number }}</span>@endif
                        {{ $event->message }}
                    </li>
                @endforeach
            </ul>
        @endif
    </details>

    {{-- Les joueurs --}}
    <details class="panel">
        <summary class="section-title cursor-pointer py-1">Les joueurs</summary>
        <div class="seat-grid">
            @foreach ($seats as $seat)
                @include('games._seat', ['seat' => $seat, 'showRole' => $game->isEnded()])
            @endforeach
        </div>
    </details>
</div>
