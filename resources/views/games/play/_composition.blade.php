<section class="panel h-fit">
    <h2 class="section-title flex items-center gap-2"><x-icon name="users" class="size-4" />Composition</h2>
    <ul class="mt-3 grid gap-x-4 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
        @foreach ($game->roles as $r)
            <li class="flex items-center justify-between gap-3">
                <span class="flex min-w-0 items-center gap-2.5"><x-role-icon :role="$r->role" class="size-8" /><span class="truncate">{{ $r->label }}</span></span>
                <span class="font-display tabular font-bold text-label">× {{ $r->count }}</span>
            </li>
        @endforeach
    </ul>
    <p class="mt-4 border-t border-contour-soft pt-3 text-xs text-label">
        Créée par {{ $game->creator->pseudo }}.
        @if ($game->isWaiting())
            Les rôles seront distribués au lancement.
        @endif
    </p>
</section>
