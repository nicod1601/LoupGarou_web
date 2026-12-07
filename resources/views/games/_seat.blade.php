{{-- $seat : GamePlayer ou numéro de place libre ; $showRole : afficher tous les rôles (maître du jeu, fin de partie) ; les morts sont toujours révélés ;
     $notes : bouton de note de suspicion (privée, gardée sur l'appareil par resources/js/app.js) --}}
@if ($seat instanceof \App\Models\GamePlayer)
    <div @class(['seat', 'seat-me' => $seat->user_id === auth()->id(), 'seat-dead' => ! $seat->is_alive])>
        <span class="seat-number">{{ $seat->number }}</span>
        @if (($notes ?? false) && $seat->is_alive && $seat->user_id !== auth()->id())
            <button type="button" class="seat-note" data-note-for="{{ $seat->id }}" data-empty="true"
                    title="Ma note sur {{ $seat->user->pseudo }} (visible par moi seul)" aria-label="Note sur {{ $seat->user->pseudo }}">✎</button>
        @endif
        <img src="{{ $seat->user->avatar_url }}" alt="Avatar de {{ $seat->user->pseudo }}" class="seat-avatar">
        <p class="seat-name" title="{{ $seat->user->pseudo }}">{{ $seat->user->pseudo }}</p>
        @unless ($seat->is_alive)
            <span class="absolute right-1.5 top-1.5 text-sm" title="Éliminé">💀</span>
        @endunless
        @if (($showRole || ! $seat->is_alive) && $seat->role)
            <div class="mt-2 flex flex-col items-center gap-1 text-[11px] font-medium leading-tight text-gold sm:text-xs">
                <x-role-icon :role="$seat->role" class="size-9 sm:size-11" />
                <span>{{ $seat->role_label }}</span>
            </div>
        @endif
    </div>
@else
    <div class="seat seat-empty">
        <span class="seat-number">{{ $seat }}</span>
        <div class="flex size-14 items-center justify-center rounded-lg border border-dashed border-line text-2xl sm:size-20">?</div>
        <p class="seat-name">Place libre</p>
    </div>
@endif
