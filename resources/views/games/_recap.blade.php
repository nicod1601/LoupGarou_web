{{-- Récap d'une partie terminée ($recap : GameView::recap()) : qui était qui, puis tout ce qui s'est passé, nuit après nuit. --}}
<section class="panel">
    <h2 class="section-title flex items-center gap-2"><x-icon name="scroll" class="size-4" />Récap de la partie</h2>
    <p class="mt-1 text-sm text-label">Tous les secrets sont révélés : rôles, choix de la nuit et votes.</p>

    <ul class="mt-4 grid gap-2 sm:grid-cols-2 2xl:grid-cols-3">
        @foreach ($recap['players'] as $row)
            @php $p = $row['player']; @endphp
            <li @class(['flex items-center gap-3 rounded-[5px] border bg-sheet-2 px-3 py-2', 'border-lamp/60' => $row['won'], 'border-contour' => ! $row['won']])>
                <span class="seat-number">{{ $p->number }}</span>
                <x-role-icon :role="$p->role" class="size-9" />
                <div class="min-w-0 flex-1">
                    <p @class(['truncate text-sm font-semibold', 'line-through decoration-1' => ! $p->is_alive])>{{ $p->user->pseudo }}</p>
                    <p class="truncate text-xs text-label">{{ $p->role_label }} · {{ config('loupgarou.teams.'.$row['camp']) }}</p>
                </div>
                @if ($row['won'])
                    <span class="badge badge-lamp shrink-0"><x-icon name="trophy" />Gagnant</span>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        @foreach ($recap['days'] as $day)
            <details class="rounded-[5px] border border-contour bg-sheet-2 p-3" data-keep="recap-{{ $day['day'] }}" open>
                <summary class="font-display cursor-pointer font-semibold uppercase tracking-[0.04em] text-lamp">
                    {{ $day['day'] === 0 ? 'Avant la première nuit' : 'Nuit et jour '.$day['day'] }}
                </summary>
                <ul class="mt-2 space-y-1.5 text-sm">
                    @foreach ($day['events'] as $event)
                        <li @class(['text-lamp-soft' => $event->visibility === 'master'])>
                            <x-event-text :event="$event" />
                        </li>
                    @endforeach
                </ul>
                @if ($day['votes']->isNotEmpty())
                    <p class="font-display mt-3 text-sm font-semibold uppercase text-label">Qui a voté contre qui</p>
                    <ul class="mt-1 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-2">
                        @foreach ($day['votes'] as $vote)
                            <li class="flex items-center gap-1.5"><x-icon name="ballot" class="size-3.5 text-label" />{{ $vote }}</li>
                        @endforeach
                    </ul>
                @endif
            </details>
        @endforeach
    </div>
</section>
