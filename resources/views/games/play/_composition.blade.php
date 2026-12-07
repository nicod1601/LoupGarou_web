<aside class="panel h-fit">
    <h2 class="section-title">Composition</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @foreach ($game->roles as $r)
            <li class="flex items-center justify-between gap-3">
                <span class="flex min-w-0 items-center gap-2.5"><x-role-icon :role="$r->role" class="size-8" /><span class="truncate">{{ $r->label }}</span></span>
                <span class="badge">× {{ $r->count }}</span>
            </li>
        @endforeach
    </ul>
    @if ($game->ghost_mode)
        <p class="mt-4 rounded-lg border border-line bg-panel-2 px-3 py-2 text-xs text-mute">
            👻 <span class="font-semibold text-moon">Mode fantôme</span> : les joueurs éliminés voient tous les rôles.
        </p>
    @endif
    <p class="mt-4 border-t border-line pt-3 text-xs text-mute">
        Créée par {{ $game->creator->pseudo }}.
        @if ($game->isWaiting())
            Les rôles seront distribués au lancement.
        @endif
    </p>
</aside>
