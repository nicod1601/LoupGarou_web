@extends('layouts.app')
@section('title', 'Connexion')

@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-6 text-center">
        <img src="{{ asset('images/logo.svg') }}" alt="" class="mx-auto size-20">
        <h1 class="page-title mt-3">Connexion</h1>
        <p class="mt-1 text-sm text-mute">Le village t'attend.</p>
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

        <label class="flex items-center gap-2 text-sm text-mute">
            <input type="checkbox" name="remember" class="rounded border-line bg-night"> Rester connecté
        </label>

        <button type="submit" class="btn btn-primary w-full">Se connecter</button>

        <p class="text-center text-sm text-mute">
            Pas encore de compte ? <a href="{{ route('register') }}" class="font-semibold text-gold hover:underline">Créer un compte</a>
        </p>
    </form>
</div>
@endsection
