{{-- Mode Table, sur téléphone : le village en liste compacte (la carte est réservée aux grands écrans). --}}
<section class="panel lg:hidden" aria-label="Le village">
    <h2 class="section-title flex items-center gap-2"><x-icon name="users" class="size-4" />Le village</h2>
    <ul class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-sm">
        @foreach ($game->players->sortBy('number') as $resident)
            <li @class(['flex min-w-0 items-center gap-2', 'text-label' => ! $resident->is_alive])>
                <span class="seat-number seat-number-sm">{{ $resident->number }}</span>
                <span @class(['truncate', 'line-through' => ! $resident->is_alive, 'text-lamp' => $resident->user_id === auth()->id()])>{{ $resident->display_name }}</span>
                @if ($resident->id === ($mayorId ?? null))<x-icon name="trophy" class="size-4 shrink-0 text-lamp" /><span class="sr-only">Maire</span>@endif
                @unless ($resident->is_alive)<x-icon name="grave" class="size-4 shrink-0" />@endunless
                @if ($resident->role && ($game->isEnded() || ($game->reveal_dead_roles && ! $resident->is_alive)))
                    <span class="ml-auto shrink-0 text-xs text-lamp">{{ $resident->role_label }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</section>
