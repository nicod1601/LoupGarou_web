@extends('layouts.app')
@section('title', 'Inscription')

@section('content')
<div class="mx-auto max-w-md">
    <div class="mb-6 flex flex-col items-center text-center">
        <x-role-icon role="loup_garou" class="size-20" />
        <h1 class="page-title mt-3">Créer un compte</h1>
        <p class="mt-1 text-sm text-mute">Choisis ton nom et ton visage pour le village.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="panel space-y-5">
        @csrf

        <div class="flex items-center gap-4">
            <img data-avatar-preview src="{{ asset('images/default-avatar.svg') }}" alt="Aperçu de ton avatar"
                 class="size-20 shrink-0 rounded-xl border border-line object-cover sm:size-24">
            <div class="min-w-0 flex-1">
                <label for="avatar" class="label">Image de profil</label>
                <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp" required data-avatar-input
                       class="block w-full text-sm text-mute file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-line file:bg-panel-2 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-moon hover:file:bg-line">
                <p class="hint">JPG, PNG ou WebP · 2 Mo maximum</p>
            </div>
        </div>
        @error('avatar') <p class="error">{{ $message }}</p> @enderror

        <div>
            <label for="pseudo" class="label">Pseudo</label>
            <input id="pseudo" name="pseudo" type="text" value="{{ old('pseudo') }}" required minlength="3" maxlength="20" autocomplete="username" class="input">
            @error('pseudo') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label">Mot de passe</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
            <p class="hint">8 caractères minimum</p>
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="label">Confirmer le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>

        <button type="submit" class="btn btn-primary w-full">Créer mon compte</button>

        <p class="text-center text-sm text-mute">
            Déjà inscrit ? <a href="{{ route('login') }}" class="font-semibold text-gold hover:underline">Se connecter</a>
        </p>
    </form>
</div>
@endsection
