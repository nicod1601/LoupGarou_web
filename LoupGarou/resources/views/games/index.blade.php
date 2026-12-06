@extends('layouts.app')
@section('title', 'Parties')

@section('content')
<div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="font-display text-3xl font-bold">Les parties</h1>
        <p class="mt-1 text-sm text-mute">Rejoins une partie ou crée la tienne.</p>
    </div>
    <a href="{{ route('games.create') }}" class="btn btn-primary">＋ Créer une partie</a>
</div>

<h2 class="mb-3 font-display text-lg font-semibold text-gold">En attente de joueurs</h2>
@if ($open->isEmpty())
    <div class="panel text-center text-mute">Aucune partie en attente pour le moment. Crée la première !</div>
@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($open as $game)
            @include('games._card', ['game' => $game])
        @endforeach
    </div>
@endif

@if ($mine->isNotEmpty())
    <h2 class="mb-3 mt-10 font-display text-lg font-semibold text-gold">Mes parties en cours</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($mine as $game)
            @include('games._card', ['game' => $game])
        @endforeach
    </div>
@endif
@endsection
