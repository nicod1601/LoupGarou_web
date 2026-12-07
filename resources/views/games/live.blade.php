{{--
    Écran complet d'une partie (rafraîchi par JavaScript).
    Variables : voir App\Services\GameView::screen().
--}}
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2 text-sm">
        @if ($game->isEnded())
            <span class="badge border-gold/50 text-gold">Terminée</span>
        @elseif ($game->isStarted())
            <span class="badge border-blood/50 text-red-300">
                {{ $game->phase === 'night' ? '🌙 Nuit' : '☀️ Jour' }} {{ $game->day_number ?: '' }}
            </span>
        @else
            <span class="badge border-emerald-500/40 text-emerald-300">En attente · {{ $game->players->count() }}/{{ $game->max_players }}</span>
        @endif
        <span class="badge">
            @if ($game->auto_master)
                🤖 Maître du jeu automatique
            @else
                <img src="{{ $game->master->avatar_url }}" alt="" class="h-4 w-4 rounded-full object-cover">
                Maître du jeu : {{ $game->master->pseudo }}
            @endif
        </span>
    </div>

    <div class="flex w-full flex-wrap items-stretch gap-2 sm:w-auto sm:items-center">
        @if ($canJoin)
            <form method="POST" action="{{ route('games.join', $game) }}" class="max-sm:flex-1">@csrf
                <button class="btn btn-primary max-sm:w-full">Rejoindre la partie</button>
            </form>
        @endif

        @if ($me && $game->isWaiting())
            <form method="POST" action="{{ route('games.leave', $game) }}" class="max-sm:flex-1">@csrf
                <button class="btn max-sm:w-full">Quitter</button>
            </form>
        @endif

        @if ($isHost && $game->isWaiting())
            <form method="POST" action="{{ route('games.start', $game) }}" class="max-sm:flex-1">@csrf
                <button class="btn btn-primary max-sm:w-full" @disabled($game->players->count() < $game->max_players)
                        title="{{ $game->players->count() < $game->max_players ? 'Il faut que toutes les places soient prises' : '' }}">
                    🎲 Lancer la partie
                </button>
            </form>
        @endif

        @if ($isHost && $game->isEnded() && ! $nextGame)
            <form method="POST" action="{{ route('games.relaunch', $game) }}" class="max-sm:flex-1">@csrf
                <button class="btn btn-primary max-sm:w-full">🔁 Relancer une partie</button>
            </form>
        @endif

        @if ($isHost && $game->isOngoing())
            <form method="POST" action="{{ route('games.master.end', $game) }}"
                  onsubmit="return confirm('Arrêter la partie maintenant ?')" class="max-sm:flex-1">@csrf
                <button class="btn max-sm:w-full">🏁 Arrêter la partie</button>
            </form>
        @endif

        @if ($canDelete)
            <form method="POST" action="{{ route('games.destroy', $game) }}"
                  onsubmit="return confirm('Supprimer définitivement cette partie ?')" class="max-sm:flex-1">
                @csrf @method('DELETE')
                <button class="btn btn-danger max-sm:w-full">Supprimer</button>
            </form>
        @endif
    </div>
</div>

@if ($game->isEnded())
    <div class="panel mb-6 border-gold/50 text-center">
        <p class="text-4xl">🏆</p>
        <p class="mt-2 font-display text-2xl font-bold text-gold">{{ $winner }}</p>
        <p class="text-sm text-mute">{{ in_array($game->winner, ['personne', 'maitre']) ? 'Fin de la partie.' : 'remporte la partie !' }}</p>
    </div>
@endif

@if ($nextGame)
    {{-- Les écrans ouverts sur cette partie basculent tout seuls vers la nouvelle (voir resources/js/app.js). --}}
    <div class="panel mb-6 border-emerald-500/50 text-center" data-next-game="{{ $nextGame }}">
        <p class="font-semibold">🔁 Une nouvelle partie a été lancée avec les mêmes joueurs.</p>
        <a href="{{ $nextGame }}" class="btn btn-primary mt-3">Aller à la nouvelle partie</a>
    </div>
@endif

@if ($timer)
    @include('games._timer')
@endif

@if ($wake)
    <span hidden data-wake></span>
@endif

@if ($recap)
    @include('games._recap')
@endif

@if ($game->isWaiting())
    {{-- ===== Salle d'attente ===== --}}
    @if ($isHost && $game->auto_master && $game->players->count() < $game->max_players)
        <div class="mb-6 rounded-lg border border-line bg-panel px-4 py-3 text-sm text-mute">
            🤖 Cette partie se joue sans maître humain. Il manque encore {{ $game->max_players - $game->players->count() }} joueur(s) :
            tu pourras lancer la partie quand les {{ $game->max_players }} places seront prises. Ensuite, le site enchaîne tout seul la nuit, le débat et le vote.
        </div>
    @elseif ($isMaster && $game->players->count() < $game->max_players)
        <div class="mb-6 rounded-lg border border-line bg-panel px-4 py-3 text-sm text-mute">
            Tu es le maître du jeu. Il manque encore {{ $game->max_players - $game->players->count() }} joueur(s) :
            tu pourras lancer la partie quand les {{ $game->max_players }} places seront prises, et les rôles seront alors distribués au hasard.
            Ensuite, c'est toi qui réveilles chaque rôle et fais avancer la nuit ; les joueurs verront seulement leur carte et leurs choix.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
        <section>
            <div class="seat-grid">
                @foreach ($seats as $seat)
                    @include('games._seat', ['seat' => $seat, 'showRole' => false])
                @endforeach
            </div>
        </section>
        @include('games.play._composition')
    </div>

@elseif ($master)
    @include('games.play.master')

@elseif ($player)
    @include('games.play.player')

@else
    {{-- ===== Spectateur ===== --}}
    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <section class="seat-grid content-start">
            @foreach ($seats as $seat)
                @include('games._seat', ['seat' => $seat, 'showRole' => $game->isEnded()])
            @endforeach
        </section>
        @include('games._events', ['events' => $events])
    </div>
@endif
