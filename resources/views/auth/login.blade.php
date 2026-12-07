@extends('layouts.app')
@section('title', 'Connexion')

@section('content')
<div class="mx-auto grid max-w-5xl items-center gap-12 lg:grid-cols-[minmax(0,1fr)_26rem] lg:py-10">
    @include('auth._welcome')

    <div>
    <div class="mb-6 text-center lg:text-left">
        <img src="{{ asset('images/logo.svg') }}" alt="" class="mx-auto size-16 lg:hidden">
        <h1 class="page-title mt-3 lg:mt-0">Connexion</h1>
        <p class="mt-1 text-sm text-label">Le village t'attend.</p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="panel space-y-5">
        @csrf

        <div>
            <label for="pseudo" class="label">Pseudo</label>
            <input id="pseudo" name="pseudo" type="text" value="{{ old('pseudo') }}" required autofocus autocomplete="username" class="input">
            @error('pseudo') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label">Mot de passe</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-label">
            <input type="checkbox" name="remember" class="check !mt-0"> Rester connecté sur cet ordinateur
        </label>

        <button type="submit" class="btn btn-primary btn-block">Se connecter<x-icon name="arrow-right" /></button>

        <p class="text-center text-sm text-label">
            Pas encore de compte ? <a href="{{ route('register') }}" class="font-semibold text-lamp hover:underline">Créer un compte</a>
        </p>
    </form>
    </div>
</div>
@endsection
