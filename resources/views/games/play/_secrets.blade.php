{{-- Tout ce que le maître sait en plus des rôles ($secrets : GameView::secrets()). Vu par le maître et, en mode fantôme, par les morts. --}}
@forelse ($secrets['groups'] as $group)
    <div class="rounded-[5px] border border-contour bg-sheet-2 p-3">
        <p class="font-display flex items-center gap-2 font-semibold uppercase tracking-[0.03em] text-lamp">
            <x-role-icon :role="$group['role']" class="size-7" /> {{ $group['title'] }}
        </p>
        <ul class="mt-2 space-y-1 text-sm">
            @foreach ($group['players'] as $gp)
                <li @class(['flex items-center gap-2', 'text-label line-through' => ! $gp->is_alive])>
                    <span class="seat-number seat-number-sm">{{ $gp->number }}</span>
                    <span class="min-w-0 truncate">{{ $gp->user->pseudo }}</span>
                    <span class="shrink-0 text-xs text-label">{{ $gp->role_label }}</span>
                </li>
            @endforeach
        </ul>
        @if ($group['note'])
            <p class="mt-2 text-xs text-label">{{ $group['note'] }}</p>
        @endif
    </div>
@empty
    <p class="text-sm text-label">Rien de particulier pour l'instant.</p>
@endforelse

@foreach ($secrets['notes'] as $note)
    <p class="flex items-start gap-2 text-sm text-label">
        <x-role-icon :role="$note['role']" class="mt-0.5 size-6" />
        <span class="min-w-0 flex-1">{{ $note['text'] }}</span>
    </p>
@endforeach
