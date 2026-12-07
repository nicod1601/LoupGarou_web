@extends('layouts.app')
@section('title', 'Mon profil')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center gap-4">
        <img src="{{ $user->avatar_url }}" alt="" class="size-16 shrink-0 rounded-[6px] border-2 border-lamp object-cover sm:size-20">
        <div class="min-w-0">
            <h1 class="page-title truncate">{{ $user->pseudo }}</h1>
            <p class="text-sm text-label">Inscrit le {{ $user->created_at?->locale('fr')->translatedFormat('j F Y') }}</p>
        </div>
    </div>

    {{-- ===== Statistiques (parties terminées) ===== --}}
    <section class="space-y-3" aria-labelledby="stats-title">
        <h2 id="stats-title" class="section-title">Mes statistiques</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="panel !p-4">
                <p class="font-display tabular text-[2.6rem] leading-none font-bold text-lamp">{{ $stats['played'] }}</p>
                <p class="text-sm text-label">{{ $stats['played'] > 1 ? 'parties jouées' : 'partie jouée' }}</p>
            </div>
            <div class="panel !p-4">
                <p class="font-display tabular text-[2.6rem] leading-none font-bold text-lamp">{{ $stats['wins'] }}</p>
                <p class="text-sm text-label">{{ $stats['wins'] > 1 ? 'victoires' : 'victoire' }}{{ $stats['rate'] !== null ? ' · '.$stats['rate'].' %' : '' }}</p>
            </div>
            <div class="panel !p-4">
                <p class="font-display tabular text-[2.6rem] leading-none font-bold text-lamp">{{ $stats['survived'] }}</p>
                <p class="text-sm text-label">fois en vie à la fin</p>
            </div>
            <div class="panel !p-4">
                <p class="font-display tabular text-[2.6rem] leading-none font-bold text-lamp">{{ $user->mastered_games_count }}</p>
                <p class="text-sm text-label">{{ $user->mastered_games_count > 1 ? 'parties menées' : 'partie menée' }} comme maître</p>
            </div>
        </div>

        @if ($stats['played'] === 0)
            <p class="panel !p-4 text-sm text-label">Pas encore de partie terminée : tes victoires, tes camps et tes rôles préférés apparaîtront ici.</p>
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="panel !p-4">
                    <h3 class="section-title">Par camp</h3>
                    <ul class="mt-3 space-y-3 text-sm">
                        @foreach ($stats['camps'] as $team => $camp)
                            @continue($camp['played'] === 0)
                            <li>
                                <div class="flex items-center justify-between gap-3">
                                    <span>{{ $camp['label'] }}</span>
                                    <span class="text-xs text-label">{{ $camp['wins'] }} / {{ $camp['played'] }} {{ $camp['wins'] > 1 ? 'gagnées' : 'gagnée' }}</span>
                                </div>
                                <div class="bar mt-1.5" role="presentation"><span style="width: {{ round($camp['wins'] / $camp['played'] * 100) }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="panel !p-4">
                    <h3 class="section-title">Rôles les plus joués</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($stats['roles'] as $row)
                            <li class="flex items-center gap-2.5">
                                <x-role-icon :role="$row['role']" class="size-8" />
                                <span class="min-w-0 flex-1 truncate">{{ $row['label'] }}</span>
                                <span class="badge">× {{ $row['count'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="panel !p-4">
                <h3 class="section-title">Dernières parties</h3>
                <ul class="mt-3 divide-y divide-contour text-sm">
                    @foreach ($stats['recent'] as $row)
                        <li>
                            <a href="{{ route('games.show', $row['game']) }}" class="flex items-center gap-3 py-2 hover:text-lamp">
                                <x-role-icon :role="$row['role']" class="size-8" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $row['game']->name }}</span>
                                    <span class="block text-xs text-label">{{ $row['label'] }} · {{ $row['game']->started_at?->locale('fr')->translatedFormat('j F Y') }}</span>
                                </span>
                                @if ($row['won'])
                                    <span class="badge badge-lamp shrink-0"><x-icon name="trophy" />Victoire</span>
                                @else
                                    <span class="badge shrink-0">Défaite</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    {{-- ===== Identité : pseudo et image de profil ===== --}}
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="panel space-y-5">
        @csrf
        @method('PUT')
        <h2 class="section-title">Mes informations</h2>

        <div class="flex items-center gap-4">
            <img data-avatar-preview src="{{ $user->avatar_url }}" alt="Aperçu de ton avatar"
                 class="size-20 shrink-0 rounded-[6px] border-2 border-lamp object-cover sm:size-24">
            <div class="min-w-0 flex-1">
                <label for="avatar" class="label">Image de profil</label>
                <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp" data-avatar-input
                       class="block w-full text-sm text-label file:mr-3 file:cursor-pointer file:rounded-[5px] file:border file:border-contour file:bg-sheet-2 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-paper hover:file:bg-sheet-3">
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
