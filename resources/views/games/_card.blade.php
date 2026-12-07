<a href="{{ route('games.show', $game) }}" class="panel block transition hover:-translate-y-0.5 hover:border-gold/50 hover:shadow-glow">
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

    <div class="meter mt-3" role="presentation"><span style="width: {{ min(100, round($game->players_count / max(1, $game->max_players) * 100)) }}%"></span></div>

    <div class="mt-4 flex items-center gap-2 text-sm text-mute">
        @if ($game->auto_master)
            <span class="flex h-6 w-6 items-center justify-center" aria-hidden="true">🤖</span>
            <span>Maître du jeu : <span class="font-semibold text-moon">automatique</span></span>
        @else
            <img src="{{ $game->master->avatar_url }}" alt="" class="h-6 w-6 rounded-full object-cover">
            <span>Maître du jeu : <span class="font-semibold text-moon">{{ $game->master->pseudo }}</span></span>
        @endif
    </div>
</a>
