{{-- Base des pages d'erreur : chaque code fournit code, heading, text et icon (un rôle). --}}
@extends('layouts.app')
@section('title')@yield('heading')@endsection

@section('content')
<div class="mx-auto flex max-w-md flex-col items-center py-8 text-center sm:py-16">
    <x-role-icon :role="trim($__env->yieldContent('icon'))" class="size-28 sm:size-32" />
    <p class="tabular mt-6 font-display text-6xl font-bold leading-none text-lamp">@yield('code')</p>
    <h1 class="page-title mt-2">@yield('heading')</h1>
    <p class="mt-3 text-label">@yield('text')</p>
    <div class="mt-8 flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
        <a href="{{ auth()->check() ? route('games.index') : route('login') }}" class="btn btn-primary">
            <x-icon name="arrow-left" />{{ auth()->check() ? 'Retour aux parties' : 'Aller à la connexion' }}
        </a>
    </div>
</div>
@endsection
