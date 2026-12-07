@extends('layouts.app')
@section('title', 'Mon profil')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center gap-4">
        <img src="{{ $user->avatar_url }}" alt="" class="size-16 shrink-0 rounded-xl border border-line object-cover sm:size-20">
        <div class="min-w-0">
            <h1 class="page-title truncate">{{ $user->pseudo }}</h1>
            <p class="text-sm text-mute">Inscrit le {{ $user->created_at?->locale('fr')->translatedFormat('j F Y') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div class="panel !p-4 text-center">
            <p class="font-display text-3xl font-bold text-gold">{{ $user->games_count }}</p>
            <p class="text-sm text-mute">{{ $user->games_count > 1 ? 'parties jouées' : 'partie jouée' }}</p>
        </div>
        <div class="panel !p-4 text-center">
            <p class="font-display text-3xl font-bold text-gold">{{ $user->mastered_games_count }}</p>
            <p class="text-sm text-mute">{{ $user->mastered_games_count > 1 ? 'parties menées' : 'partie menée' }} comme maître</p>
        </div>
    </div>

    {{-- ===== Identité : pseudo et image de profil ===== --}}
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="panel space-y-5">
        @csrf
        @method('PUT')
        <h2 class="section-title">Mes informations</h2>

        <div class="flex items-center gap-4">
            <img data-avatar-preview src="{{ $user->avatar_url }}" alt="Aperçu de ton avatar"
                 class="size-20 shrink-0 rounded-xl border border-line object-cover sm:size-24">
            <div class="min-w-0 flex-1">
                <label for="avatar" class="label">Image de profil</label>
                <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp" data-avatar-input
                       class="block w-full text-sm text-mute file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-line file:bg-panel-2 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-moon hover:file:bg-line">
                <p class="hint">Laisse vide pour garder l'image actuelle · JPG, PNG ou WebP · 2 Mo maximum</p>
            </div>
        </div>
        @error('avatar') <p class="error">{{ $message }}</p> @enderror

        <div>
            <label for="pseudo" class="label">Pseudo</label>
            <input id="pseudo" name="pseudo" type="text" value="{{ old('pseudo', $user->pseudo) }}" required minlength="3" maxlength="20" autocomplete="username" class="input">
            @error('pseudo') <p class="error">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-primary w-full sm:w-auto">Enregistrer</button>
    </form>

    {{-- ===== Mot de passe ===== --}}
    <form method="POST" action="{{ route('profile.password') }}" class="panel space-y-5">
        @csrf
        @method('PUT')
        <h2 class="section-title">Changer de mot de passe</h2>

        <div>
            <label for="current_password" class="label">Mot de passe actuel</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
            @if ($errors->passwordUpdate->has('current_password')) <p class="error">{{ $errors->passwordUpdate->first('current_password') }}</p> @endif
        </div>

        <div>
            <label for="password" class="label">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
            <p class="hint">8 caractères minimum</p>
            @if ($errors->passwordUpdate->has('password')) <p class="error">{{ $errors->passwordUpdate->first('password') }}</p> @endif
        </div>

        <div>
            <label for="password_confirmation" class="label">Confirmer le nouveau mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>

        <button type="submit" class="btn btn-primary w-full sm:w-auto">Changer le mot de passe</button>
    </form>
</div>
@endsection
