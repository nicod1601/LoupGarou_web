@extends('layouts.app')
@section('title', 'Modifier les joueurs')

@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="page-title">Les joueurs</h1>
    <p class="mt-2 text-label">{{ $game->name }} · le nom et la photo changent pour cette partie seulement, pas sur le compte du joueur.</p>
    <a href="{{ route('games.show', $game) }}" class="btn mt-4"><x-icon name="arrow-left" />Retour à la partie</a>

    @forelse ($players as $player)
        @php $bag = $errors->getBag('player'.$player->id); @endphp
        <form method="POST" action="{{ route('games.players.update', [$game, $player]) }}" enctype="multipart/form-data" class="panel mt-4">
            @csrf
            @method('PUT')
            <div class="flex items-center gap-3">
                <span class="seat-number">{{ $player->number }}</span>
                <img src="{{ $player->avatar_url }}" alt="" class="size-12 rounded-full object-cover">
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ $player->display_name }}</p>
                    <p class="truncate text-xs text-label">Compte : {{ $player->user->pseudo }}</p>
                </div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="pseudo-{{ $player->id }}" class="label">Pseudo dans la partie</label>
                    <input id="pseudo-{{ $player->id }}" name="pseudo" type="text" minlength="3" maxlength="20" class="input"
                           value="{{ $player->pseudo }}" placeholder="{{ $player->user->pseudo }}">
                    @if ($bag->has('pseudo')) <p class="error">{{ $bag->first('pseudo') }}</p> @endif
                </div>
                <div>
                    <label for="avatar-{{ $player->id }}" class="label">Nouvelle photo</label>
                    <input id="avatar-{{ $player->id }}" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="input">
                    @if ($bag->has('avatar')) <p class="error">{{ $bag->first('avatar') }}</p> @endif
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                @if ($player->avatar)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reset_avatar" value="1" class="check">Revenir à la photo du compte</label>
                @else
                    <span></span>
                @endif
                <button class="btn btn-primary"><x-icon name="check" />Enregistrer</button>
            </div>
        </form>
    @empty
        <p class="panel mt-4 text-label">Personne n'a encore rejoint la partie.</p>
    @endforelse
</div>
@endsection
