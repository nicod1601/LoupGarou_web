{{-- Mode fantôme : un mort voit tous les rôles et les secrets du maître (masqués par défaut). --}}
<section class="panel" data-reveal="ghost" data-revealed="false">
    <div class="flex items-center justify-between gap-3">
        <h2 class="section-title flex items-center gap-2"><x-icon name="ghost" class="size-4" />Mode fantôme</h2>
        @if ($game->table_mode)
            <button type="button" class="btn btn-sm peek" data-reveal-peek="ghost" aria-pressed="false"><x-icon name="eye" />Maintiens</button>
        @else
            <button type="button" class="btn btn-sm" data-reveal-toggle="ghost" data-show="Tout voir" data-hide="Masquer" aria-pressed="false">Tout voir</button>
        @endif
    </div>
    <p data-mask class="mt-3 text-sm text-label">Tu es éliminé : tu peux voir tous les rôles et les secrets du maître du jeu. Affiche-les quand personne ne regarde ton écran, et ne révèle rien !</p>
    <div data-secret class="mt-3 space-y-3">
        <ul class="divide-y divide-contour-soft">
            @foreach ($game->players as $gp)
                <li @class(['flex items-center gap-3 py-2', 'opacity-50' => ! $gp->is_alive])>
                    <span class="seat-number seat-number-sm">{{ $gp->number }}</span>
                    <x-role-icon :role="$gp->role" class="size-8" />
                    <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $gp->user->pseudo }}</span>
                    <span class="shrink-0 text-xs text-lamp">{{ $gp->role_label }}</span>
                </li>
            @endforeach
        </ul>
        @include('games.play._secrets', ['secrets' => $player['secrets']])
    </div>
</section>
