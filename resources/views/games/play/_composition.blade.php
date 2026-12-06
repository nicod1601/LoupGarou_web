<aside class="panel h-fit">
    <h2 class="font-display text-lg font-semibold text-gold">Composition</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @foreach ($game->roles as $r)
            <li class="flex items-center justify-between gap-3">
                <span>{{ $r->icon }} {{ $r->label }}</span>
                <span class="badge">× {{ $r->count }}</span>
            </li>
        @endforeach
    </ul>
    <p class="mt-4 border-t border-line pt-3 text-xs text-mute">
        Créée par {{ $game->creator->pseudo }}.
        @if ($game->isWaiting())
            Les rôles seront distribués au lancement.
        @endif
    </p>
</aside>
