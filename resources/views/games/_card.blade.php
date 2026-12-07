{{-- Une partie dans la liste : ses maisons (allumées = places prises), son nom, son maître, son état. --}}
<li>
    <a href="{{ route('games.show', $game) }}" class="group grid grid-cols-[1fr_auto] items-center gap-x-5 gap-y-2 px-4 py-4 transition hover:bg-sheet-2 sm:grid-cols-[minmax(0,1fr)_12rem_9rem_1.5rem] sm:px-5">
        <span class="min-w-0">
            <span class="font-display block truncate text-xl font-bold uppercase leading-tight tracking-[0.02em] group-hover:text-lamp">{{ $game->name }}</span>
            <span class="mt-1 flex items-center gap-2 text-sm text-label">
                @if ($game->auto_master)
                    <x-icon name="robot" class="size-4" />Maître automatique
                @else
                    <img src="{{ $game->master->avatar_url }}" alt="" class="size-5 rounded-full object-cover">MJ : {{ $game->master->pseudo }}
                @endif
                @if ($game->table_mode)
                    <span class="flex items-center gap-1"><x-icon name="phone" class="size-4" />Table</span>
                @endif
            </span>
        </span>

        <span class="col-span-2 row-start-2 flex items-center gap-3 sm:col-span-1 sm:row-start-auto">
            <span class="meter w-28" aria-hidden="true">
                @for ($n = 0; $n < $game->max_players; $n++)
                    <span @if ($n < $game->players_count) data-on @endif></span>
                @endfor
            </span>
            <span class="font-display tabular text-sm font-semibold text-label">{{ $game->players_count }}/{{ $game->max_players }}</span>
        </span>

        <span class="justify-self-end sm:justify-self-start">
            @if ($game->isEnded())
                <span class="badge"><x-icon name="flag" />Terminée</span>
            @elseif ($game->isStarted())
                <span class="badge badge-lamp"><x-icon name="moon" />En cours</span>
            @else
                <span class="badge badge-ok"><x-icon name="house" />Ouverte</span>
            @endif
        </span>

        <x-icon name="arrow-right" class="hidden text-label transition group-hover:translate-x-0.5 group-hover:text-lamp sm:block" />
    </a>
</li>
