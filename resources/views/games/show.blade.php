@extends('layouts.app')
@section('title', $game->name)
@section('wide', true)
@section('theme-color', '#060807')

@section('content')
{{-- Tout l'écran est dans games/live : il se met à jour tout seul (voir resources/js/app.js). --}}
<div data-live data-url="{{ route('games.state', $game) }}" data-index-url="{{ route('games.index') }}" data-hash="{{ md5($html) }}"
     data-game="{{ $game->id }}" data-now="{{ now()->getTimestamp() }}">{!! $html !!}</div>

{{-- Le tchat est hors de l'écran de jeu : celui-ci est remplacé en bloc à chaque mise à jour, le message en cours de frappe serait perdu. --}}
@if ($chat)
    @include('games._chat')
@endif
@endsection
