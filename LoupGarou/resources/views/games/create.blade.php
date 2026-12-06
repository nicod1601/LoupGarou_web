@extends('layouts.app')
@section('title', 'Créer une partie')

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="font-display text-3xl font-bold">Créer une partie</h1>
    <p class="mt-1 text-sm text-mute">Les rôles seront distribués au hasard par le site quand le maître du jeu lancera la partie.</p>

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

            <div>
                <label for="master_id" class="label">Maître du jeu</label>
                <select id="master_id" name="master_id" required class="input">
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) old('master_id', auth()->id()) === $u->id)>
                            {{ $u->pseudo }}{{ $u->id === auth()->id() ? ' (moi)' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="hint">Il ne joue pas et n'apparaît pas dans la grille.</p>
                @error('master_id') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <div class="mb-3 flex items-end justify-between gap-3">
                <span class="label mb-0">Rôles de la partie</span>
                <span data-role-box data-ok="false"
                      class="badge data-[ok=true]:border-emerald-500/50 data-[ok=true]:text-emerald-300 data-[ok=false]:border-blood/60 data-[ok=false]:text-red-300">
                    <span data-role-total>0</span> / <span data-role-max>0</span> attribués
                </span>
            </div>

            @foreach ($teams as $teamKey => $teamLabel)
                <h3 class="mb-2 mt-5 font-display text-sm font-semibold uppercase tracking-wider text-gold first:mt-0">{{ $teamLabel }}</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($roles as $key => $role)
                        @continue($role['team'] !== $teamKey)
                        @php $step = $role['step'] ?? 1; $cap = $role['max'] ?? $maxPlayers; @endphp
                        <div class="flex items-center gap-3 rounded-xl border border-line bg-panel-2 p-3">
                            <span class="text-2xl">{{ $role['icon'] }}</span>
                            <div class="min-w-0 flex-1">
                                <label for="role-{{ $key }}" class="block text-sm font-semibold">{{ $role['label'] }}</label>
                                <p class="text-xs leading-snug text-mute">{{ $role['description'] }}</p>
                            </div>
                            <input id="role-{{ $key }}" name="roles[{{ $key }}]" type="number" min="0" max="{{ $cap }}" step="{{ $step }}" data-role-count
                                   value="{{ old("roles.$key", $role['default']) }}" class="input !w-16 text-center">
                        </div>
                    @endforeach
                </div>
            @endforeach
            <p class="hint">Le total des rôles doit être égal au nombre de places, avec au moins un loup-garou. Frères : 3 cartes, sœurs : 2 cartes.</p>
            @error('roles') <p class="error">{{ $message }}</p> @enderror
            @error('roles.*') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('games.index') }}" class="btn">Annuler</a>
            <button type="submit" class="btn btn-primary">Créer la partie</button>
        </div>
    </form>
</div>
@endsection
