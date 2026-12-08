@extends('layouts.app')
@section('title', 'Parties')

@section('content')
<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="page-title">Les parties</h1>
        <p class="mt-2 text-label">Rejoins un village qui cherche ses habitants, ou fonde le tien.</p>
    </div>
    <a href="{{ route('games.create') }}" class="btn btn-primary max-xs:w-full"><x-icon name="plus" />Créer une partie</a>
</div>

{{-- La liste se met à jour toute seule (voir resources/js/app.js). --}}
<div data-live-list>
<section aria-labelledby="open-title">
    <h2 id="open-title" class="section-title mb-3 flex items-center gap-2"><x-icon name="house" class="size-4" />Villages en attente de joueurs</h2>
    @if ($open->isEmpty())
        <div class="panel flex flex-col items-center gap-3 py-10 text-center">
            <x-icon name="compass" class="size-10 text-label" />
            <p class="font-display text-xl font-bold uppercase">Aucun village ouvert</p>
            <p class="text-sm text-label">Crée la première partie et partage son nom à ta classe.</p>
        </div>
    @else
        <ul class="panel divide-y divide-contour-soft !p-0">
            @foreach ($open as $game)
                @include('games._card', ['game' => $game])
            @endforeach
        </ul>
    @endif
</section>

@if ($mine->isNotEmpty())
    <section aria-labelledby="mine-title" class="mt-10">
        <h2 id="mine-title" class="section-title mb-3 flex items-center gap-2"><x-icon name="user" class="size-4" />Mes parties</h2>
        <ul class="panel divide-y divide-contour-soft !p-0">
            @foreach ($mine as $game)
                @include('games._card', ['game' => $game])
            @endforeach
        </ul>
    </section>
@endif
</div>
@endsection
