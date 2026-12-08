@extends('layouts.app')
@section('title', 'Créer une partie')

@section('content')
<div class="mx-auto max-w-5xl">
    <h1 class="page-title">Créer une partie</h1>
    <p class="mt-2 text-label">Les rôles seront distribués au hasard par le site au lancement de la partie.</p>

    <form method="POST" action="{{ route('games.store') }}" data-game-form class="panel mt-6 space-y-6">
        @csrf

        <div>
            <label for="name" class="label">Nom de la partie</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required minlength="3" maxlength="40" class="input" placeholder="La nuit des loups">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="max_players" class="label">Nombre de places</label>
                <input id="max_players" name="max_players" type="number" data-max-players
                       value="{{ old('max_players', 6) }}" min="{{ $minPlayers }}" max="{{ $maxPlayers }}" required class="input">
                <p class="hint">Sans compter le maître du jeu ({{ $minPlayers }} à {{ $maxPlayers }}).</p>
                @error('max_players') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div data-master-field @if (old('auto_master')) hidden @endif>
                <label for="master_id" class="label">Maître du jeu</label>
                <select id="master_id" name="master_id" class="input" @disabled(old('auto_master'))>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) old('master_id', auth()->id()) === $u->id)>
                            {{ $u->pseudo }}{{ $u->id === auth()->id() ? ' (moi)' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="hint">Il ne joue pas et n'apparaît pas dans la grille.</p>
                @error('master_id') <p class="error">{{ $message }}</p> @enderror
            </div>

            <label data-creator-plays @unless (old('auto_master')) hidden @endunless class="option self-end">
                <input type="checkbox" name="creator_plays" value="1" @checked(old('creator_plays', true)) class="check">
                <span>
                    <span class="block text-sm font-semibold">Je participe à la partie</span>
                    <span class="block text-xs leading-snug text-label">Tu prends la place n°1.</span>
                </span>
            </label>
        </div>

        <label class="option">
            <input type="checkbox" name="auto_master" value="1" data-auto-master @checked(old('auto_master')) class="check">
            <span>
                <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon name="robot" class="size-4 text-lamp" />Maître du jeu automatique</span>
                <span class="block text-xs leading-snug text-label">Pas de maître humain : le site enchaîne les étapes de la nuit, le débat et le vote. En cas d'égalité, les ex æquo se départagent au pierre-feuille-ciseaux. Les rôles qui se jouent à la voix ne sont pas disponibles.</span>
            </span>
        </label>

        <label class="option">
            <input type="checkbox" name="table_mode" value="1" data-table-mode @checked(old('table_mode')) class="check">
            <span>
                <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon name="phone" class="size-4 text-lamp" />Mode Table : tous dans la même pièce</span>
                <span class="block text-xs leading-snug text-label">Chacun joue sur son téléphone et le maître du jeu parle à voix haute. La nuit, tous les écrans sont sombres et identiques, aucun téléphone ne vibre, et ce qui se fait au toucher (les amoureux) reste au toucher.</span>
                @error('table_mode') <span class="error block">{{ $message }}</span> @enderror
            </span>
        </label>

        <label class="option">
            <input type="checkbox" name="ghost_mode" value="1" @checked(old('ghost_mode')) class="check">
            <span>
                <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon name="ghost" class="size-4 text-lamp" />Mode fantôme</span>
                <span class="block text-xs leading-snug text-label">Les joueurs éliminés voient tous les rôles et les secrets du maître du jeu. À activer seulement si les morts savent tenir leur langue !</span>
            </span>
        </label>

        @include('games._role_options')

        @include('games._role_picker', ['counts' => collect($roles)->map(fn ($role) => $role['default'])->all(), 'disabledRoles' => []])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('games.index') }}" class="btn">Annuler</a>
            <button type="submit" class="btn btn-primary"><x-icon name="house" />Créer la partie</button>
        </div>
    </form>
</div>
@endsection
