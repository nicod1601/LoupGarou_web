@extends('layouts.app')
@section('title', $game->name)

@if ($game->isWaiting())
    @section('autorefresh', '1')
@endif

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="{{ route('games.index') }}" class="text-sm text-mute hover:text-moon">← Toutes les parties</a>
        <h1 class="mt-1 font-display text-3xl font-bold">{{ $game->name }}</h1>
        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
            @if ($game->isStarted())
                <span class="badge border-blood/50 text-red-300">En cours</span>
            @else
                <span class="badge border-emerald-500/40 text-emerald-300">En attente · {{ $game->players->count() }}/{{ $game->max_players }}</span>
            @endif
            <span class="badge">
                <img src="{{ $game->master->avatar_url }}" alt="" class="h-4 w-4 rounded-full object-cover">
                Maître du jeu : {{ $game->master->pseudo }}
            </span>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if ($canJoin)
            <form method="POST" action="{{ route('games.join', $game) }}">@csrf
                <button class="btn btn-primary">Rejoindre la partie</button>
            </form>
        @endif

        @if ($me && $game->isWaiting())
            <form method="POST" action="{{ route('games.leave', $game) }}">@csrf
                <button class="btn">Quitter</button>
            </form>
        @endif

        @if ($isMaster && $game->isWaiting())
            <form method="POST" action="{{ route('games.start', $game) }}">@csrf
                <button class="btn btn-primary" @disabled($game->players->count() < $game->max_players)
                        title="{{ $game->players->count() < $game->max_players ? 'Il faut que toutes les places soient prises' : '' }}">
                    🎲 Lancer la partie
                </button>
            </form>
        @endif

        @if ($canDelete)
            <form method="POST" action="{{ route('games.destroy', $game) }}"
                  onsubmit="return confirm('Supprimer définitivement cette partie ?')">
                @csrf @method('DELETE')
                <button class="btn btn-danger">Supprimer</button>
            </form>
        @endif
    </div>
</div>

@if ($isMaster && $game->isWaiting() && $game->players->count() < $game->max_players)
    <div class="mb-6 rounded-lg border border-line bg-panel px-4 py-3 text-sm text-mute">
        Tu es le maître du jeu. Il manque encore {{ $game->max_players - $game->players->count() }} joueur(s) :
        tu pourras lancer la partie quand les {{ $game->max_players }} places seront prises, et les rôles seront alors distribués au hasard.
    </div>
@endif

@if ($game->isStarted() && $me)
    <div class="panel mb-6 flex items-center gap-4 border-gold/50">
        <span class="text-5xl">{{ $me->role_icon }}</span>
        <div>
            <p class="text-xs uppercase tracking-widest text-mute">Ton rôle · joueur n°{{ $me->number }}</p>
            <p class="font-display text-2xl font-bold text-gold">{{ $me->role_label }}</p>
            <p class="text-sm text-mute">{{ $rolesConfig[$me->role]['description'] ?? '' }}</p>
            <p class="mt-1 text-xs text-mute">{{ config('loupgarou.teams.'.($rolesConfig[$me->role]['team'] ?? '')) }}</p>
        </div>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
    {{-- Grille des joueurs --}}
    <section>
        <div class="grid grid-cols-2 gap-x-4 gap-y-7 pt-3 sm:grid-cols-3 md:grid-cols-4">
            @foreach ($seats as $seat)
                @include('games._seat', ['seat' => $seat, 'showRole' => $isMaster && $game->isStarted()])
            @endforeach
        </div>
    </section>

    {{-- Composition de la partie --}}
    <aside class="panel h-fit">
        <h2 class="font-display text-lg font-semibold text-gold">Composition</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($game->roles as $r)
                <li class="flex items-center justify-between gap-3">
                    <span>{{ $r->icon }} {{ $r->label }}</span>
                    <span class="badge">× {{ $r->count }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 border-t border-line pt-3 text-xs text-mute">
            Créée par {{ $game->creator->pseudo }}.
            @if ($game->isWaiting())
                Les rôles seront distribués au lancement.
            @endif
        </p>
    </aside>
</div>
@endsection
