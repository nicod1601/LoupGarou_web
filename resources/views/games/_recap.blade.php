{{-- Récap d'une partie terminée ($recap : GameView::recap()) : qui était qui, puis tout ce qui s'est passé, nuit après nuit. --}}
<section class="panel mb-6">
    <h2 class="section-title">📜 Récap de la partie</h2>
    <p class="mt-1 text-xs text-mute">Tous les secrets sont révélés : rôles, choix de la nuit et votes.</p>

    <ul class="mt-4 grid gap-2 sm:grid-cols-2">
        @foreach ($recap['players'] as $row)
            @php $p = $row['player']; @endphp
            <li @class(['flex items-center gap-3 rounded-lg border bg-panel-2 px-3 py-2', 'border-gold/50' => $row['won'], 'border-line' => ! $row['won']])>
                <span class="seat-number !static !translate-x-0">{{ $p->number }}</span>
                <x-role-icon :role="$p->role" class="size-9" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ $p->user->pseudo }} @unless ($p->is_alive) <span title="Éliminé">💀</span> @endunless</p>
                    <p class="truncate text-xs text-mute">{{ $p->role_label }} · {{ config('loupgarou.teams.'.$row['camp']) }}</p>
                </div>
                @if ($row['won'])
                    <span class="badge shrink-0 border-gold/50 text-gold">🏆 Gagnant</span>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="mt-6 space-y-3">
        @foreach ($recap['days'] as $day)
            <details class="rounded-xl border border-line bg-panel-2 p-3" data-keep="recap-{{ $day['day'] }}" open>
                <summary class="cursor-pointer font-display font-semibold text-gold">
                    {{ $day['day'] === 0 ? 'Avant la première nuit' : 'Nuit et jour '.$day['day'] }}
                </summary>
                <ul class="mt-2 space-y-1.5 text-sm">
                    @foreach ($day['events'] as $event)
                        <li @class(['text-gold/90' => $event->visibility === 'master'])>
                            @if ($event->visibility === 'master')<span class="mr-1 text-xs" title="Secret du maître du jeu">🔒</span>@endif{{ $event->message }}
                        </li>
                    @endforeach
                </ul>
                @if ($day['votes']->isNotEmpty())
                    <p class="mt-3 text-xs font-semibold uppercase tracking-widest text-mute">Qui a voté contre qui</p>
                    <ul class="mt-1 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-2">
                        @foreach ($day['votes'] as $vote)
                            <li>🗳️ {{ $vote }}</li>
                        @endforeach
                    </ul>
                @endif
            </details>
        @endforeach
    </div>
</section>
