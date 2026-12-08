{{-- Maître du jeu : les joueurs et leurs rôles (masqués par défaut), avec Éliminer / Ressusciter. --}}
<section class="panel">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="section-title flex items-center gap-2"><x-icon name="users" class="size-4" />Les habitants <span class="font-sans text-xs font-normal normal-case tracking-normal">· visible par toi seul</span></h2>
        @if ($game->table_mode)
            <button type="button" class="btn btn-sm peek" data-reveal-peek="all" aria-pressed="false"><x-icon name="eye" />Maintiens pour tout voir</button>
        @else
            <button type="button" class="btn btn-sm" data-reveal-all data-show="Tout afficher" data-hide="Tout masquer" aria-pressed="false">Tout afficher</button>
        @endif
    </div>
    <ul class="mt-2 divide-y divide-contour-soft">
        @foreach ($master['roster'] as $row)
            @php $p = $row['player']; @endphp
            <li data-reveal="p{{ $p->id }}" data-revealed="false" @class(['flex flex-wrap items-center gap-3 py-2', 'opacity-55' => ! $p->is_alive])>
                <span class="seat-number">{{ $p->number }}</span>
                <span data-secret><x-role-icon :role="$p->role" class="size-9" /></span>
                <span data-mask><x-role-icon role="inconnu" class="size-9 opacity-50 grayscale" /></span>
                <div class="min-w-0 flex-1">
                    <p @class(['truncate text-sm font-semibold', 'line-through' => ! $p->is_alive])>{{ $p->display_name }}@if ($p->id === $mayorId) <span class="badge badge-lamp ml-1"><x-icon name="trophy" />Maire</span>@endif</p>
                    <p data-secret class="text-xs text-lamp">{{ $p->role_label }}
                        @foreach ($row['tags'] as $tag)
                            <span class="ml-1 inline-flex items-center gap-1 align-middle text-label"><x-role-icon :role="$tag['role']" class="size-4" />{{ $tag['label'] }}</span>
                        @endforeach
                    </p>
                    <p data-mask class="text-xs text-label">Rôle masqué</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($game->table_mode)
                        <button type="button" class="btn btn-sm peek" data-reveal-peek="p{{ $p->id }}" aria-pressed="false" aria-label="Maintenir pour voir le rôle de {{ $p->display_name }}"><x-icon name="eye" />Voir</button>
                    @else
                        <button type="button" class="btn btn-sm" data-reveal-toggle="p{{ $p->id }}" data-show="Voir" data-hide="Masquer" aria-pressed="false">Voir</button>
                    @endif
                    @if ($game->isOngoing())
                        @if ($p->is_alive)
                            <form method="POST" action="{{ route('games.master.eliminate', $game) }}" onsubmit="return confirm('Éliminer {{ $p->display_name }} ?')">@csrf
                                <input type="hidden" name="player_id" value="{{ $p->id }}">
                                <button class="btn btn-danger btn-sm">Éliminer</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('games.master.revive', $game) }}">@csrf
                                <input type="hidden" name="player_id" value="{{ $p->id }}">
                                <button class="btn btn-sm">Ressusciter</button>
                            </form>
                        @endif
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    <p class="mt-3 text-xs text-label">
        Rôles gérés à la voix (pas d'écran dédié) : petite fille, servante dévouée, juge bègue, chevalier à l'épée rouillée.
        Utilise « Éliminer / Ressusciter » pour appliquer leurs effets.
    </p>
</section>
