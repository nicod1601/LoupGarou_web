<a href="{{ route('games.show', $game) }}" class="panel block transition hover:border-gold/50">
    <div class="flex items-start justify-between gap-3">
        <h3 class="truncate font-display text-lg font-bold">{{ $game->name }}</h3>
        @if ($game->isEnded())
            <span class="badge border-gold/50 text-gold">Terminée</span>
        @elseif ($game->isStarted())
            <span class="badge border-blood/50 text-red-300">En cours</span>
        @else
            <span class="badge border-emerald-500/40 text-emerald-300">Ouverte</span>
        @endif
    </div>

    <p class="mt-3 text-3xl font-bold">
        {{ $game->players_count }}<span class="text-lg text-mute"> / {{ $game->max_players }} joueurs</span>
    </p>

    <div class="mt-4 flex items-center gap-2 text-sm text-mute">
        <img src="{{ $game->master->avatar_url }}" alt="" class="h-6 w-6 rounded-full object-cover">
        <span>Maître du jeu : <span class="font-semibold text-moon">{{ $game->master->pseudo }}</span></span>
    </div>
</a>
