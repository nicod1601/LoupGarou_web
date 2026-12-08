@extends('layouts.app')
@section('title', 'Modifier les rôles')

@section('content')
<div class="mx-auto max-w-5xl">
    <h1 class="page-title">{{ $launching ? 'Lancer sans être au complet' : 'Modifier les rôles' }}</h1>
    <p class="mt-2 text-label">
        {{ $game->name }} · {{ $players }} joueur(s) présent(s) sur {{ $game->max_players }}.
        @if ($launching)
            Retire des rôles jusqu'à en avoir exactement {{ $places }}, en gardant la partie équilibrée (environ un loup-garou pour trois ou quatre joueurs).
        @endif
    </p>

    <form method="POST" action="{{ route('games.composition.update', $game) }}" data-game-form class="panel mt-6 space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label for="max_players" class="label">Nombre de places</label>
            <input id="max_players" name="max_players" type="number" data-max-players class="input"
                   value="{{ $launching ? $places : old('max_players', $places) }}"
                   min="{{ max($minPlayers, $players) }}" max="{{ $maxPlayers }}" required @readonly($launching)>
            @error('max_players') <p class="error">{{ $message }}</p> @enderror
        </div>

        @include('games._role_options')

        <label class="option">
            <input type="checkbox" name="ghost_mode" value="1" class="check" @checked(old('_token') ? old('ghost_mode') : $game->ghost_mode)>
            <span>
                <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon name="ghost" class="size-4 text-lamp" />Mode fantôme</span>
                <span class="block text-xs leading-snug text-label">Les joueurs éliminés voient tous les rôles et les secrets du maître du jeu.</span>
            </span>
        </label>

        @include('games._role_picker', [
            'disabledRoles' => $game->auto_master ? $manualRoles : [],
            'comedianCards' => $game->comedian_cards ?? [],
        ])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('games.show', $game) }}" class="btn">Annuler</a>
            @if ($launching)
                <button type="submit" name="start" value="1" class="btn btn-primary"><x-icon name="dice" />Lancer avec {{ $players }} joueurs</button>
            @else
                <button type="submit" class="btn btn-primary"><x-icon name="check" />Enregistrer</button>
            @endif
        </div>
    </form>
</div>
@endsection
