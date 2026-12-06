{{-- $seat : GamePlayer ou numéro de place libre ; $showRole : afficher tous les rôles (maître du jeu, fin de partie) ; les morts sont toujours révélés --}}
@if ($seat instanceof \App\Models\GamePlayer)
    <div @class(['seat', 'seat-me' => $seat->user_id === auth()->id(), 'seat-dead' => ! $seat->is_alive])>
        <span class="seat-number">{{ $seat->number }}</span>
        <img src="{{ $seat->user->avatar_url }}" alt="Avatar de {{ $seat->user->pseudo }}" class="seat-avatar">
        <p class="seat-name" title="{{ $seat->user->pseudo }}">{{ $seat->user->pseudo }}</p>
        @unless ($seat->is_alive)
            <span class="absolute right-1.5 top-1.5 text-sm" title="Éliminé">💀</span>
        @endunless
        @if (($showRole || ! $seat->is_alive) && $seat->role)
            <p class="mt-1 text-xs text-gold">{{ $seat->role_icon }} {{ $seat->role_label }}</p>
        @endif
    </div>
@else
    <div class="seat seat-empty">
        <span class="seat-number">{{ $seat }}</span>
        <div class="flex h-16 w-16 items-center justify-center rounded-lg border border-dashed border-line text-2xl sm:h-20 sm:w-20">?</div>
        <p class="seat-name">Place libre</p>
    </div>
@endif
