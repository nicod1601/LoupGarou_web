@extends('layouts.app')
@section('title', $game->name)

@section('content')
<div class="mb-4">
    <a href="{{ route('games.index') }}" class="text-sm text-mute hover:text-moon">← Toutes les parties</a>
    <h1 class="mt-1 font-display text-3xl font-bold">{{ $game->name }}</h1>
</div>

{{-- Tout l'écran est dans games/live : il se met à jour tout seul (voir resources/js/app.js). --}}
<div data-live data-url="{{ route('games.state', $game) }}" data-hash="{{ md5($html) }}">{!! $html !!}</div>
@endsection
