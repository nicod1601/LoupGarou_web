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

        <div>
            <div class="sticky top-[3.4rem] z-20 -mx-4 mb-3 flex items-center justify-between gap-3 border-b border-contour/60 bg-sheet/95 px-4 py-2.5 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                <span class="label mb-0">Rôles de la partie</span>
                <span data-role-box data-ok="false"
                      class="badge data-[ok=true]:border-ok/50 data-[ok=true]:text-ok data-[ok=false]:border-mark/60 data-[ok=false]:text-mark">
                    <span data-role-total>0</span> / <span data-role-max>0</span> attribués
                </span>
            </div>

            @foreach ($teams as $teamKey => $teamLabel)
                <h3 class="section-title mb-2 mt-7 first:mt-0">{{ $teamLabel }}</h3>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($roles as $key => $role)
                        @continue($role['team'] !== $teamKey)
                        @php $step = $role['step'] ?? 1; $cap = $role['max'] ?? $maxPlayers; @endphp
                        <div class="role-row" data-role-row @if (in_array($key, $manualRoles, true)) data-manual @endif data-active="{{ (int) old("roles.$key", $role['default']) > 0 ? 'true' : 'false' }}">
                            <x-role-icon :role="$key" class="size-12 sm:size-14" />
                            <div class="min-w-0 flex-1">
                                <label for="role-{{ $key }}" class="block text-sm font-semibold">{{ $role['label'] }}</label>
                                <p class="text-xs leading-snug text-label">{{ $role['description'] }}</p>
                            </div>
                            <div class="stepper">
                                <button type="button" class="stepper-btn" data-step="-{{ $step }}" aria-label="Retirer {{ $role['label'] }}"><x-icon name="minus" class="size-4" /></button>
                                <input id="role-{{ $key }}" name="roles[{{ $key }}]" type="number" inputmode="numeric" min="0" max="{{ $cap }}" step="{{ $step }}" data-role-count
                                       value="{{ old("roles.$key", $role['default']) }}" class="stepper-input">
                                <button type="button" class="stepper-btn" data-step="{{ $step }}" aria-label="Ajouter {{ $role['label'] }}"><x-icon name="plus" class="size-4" /></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <p class="hint">Le total des rôles doit être égal au nombre de places, avec au moins un loup-garou. Frères : 3 cartes, sœurs : 2 cartes.</p>
            @error('roles') <p class="error">{{ $message }}</p> @enderror
            @error('roles.*') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('games.index') }}" class="btn">Annuler</a>
            <button type="submit" class="btn btn-primary"><x-icon name="house" />Créer la partie</button>
        </div>
    </form>
</div>
@endsection
