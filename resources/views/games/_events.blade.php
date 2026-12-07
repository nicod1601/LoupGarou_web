{{--
    Carnet de bord de la partie : $events (du plus récent au plus ancien).
    $reveal : null, ou l'identifiant de révélation des lignes secrètes du maître ('log' pour le maître, 'ghost' pour un fantôme).
    Pendant la partie, les secrets du maître et les infos privées du joueur restent masqués à l'écran :
    on les affiche à la demande (secrets) ou en maintenant sa fiche (infos privées).
--}}
@php
    $reveal ??= null;
    $masked = $game->isOngoing();
    $hasSecrets = $masked && $events->contains('visibility', 'master');
@endphp
<section class="panel">
    <div class="flex items-center justify-between gap-3">
        <h2 class="section-title flex items-center gap-2"><x-icon name="scroll" class="size-4" />Annonces du village</h2>
        @if ($hasSecrets && $reveal === 'log')
            @if ($game->table_mode)
                <button type="button" class="btn btn-sm peek" data-reveal-peek="log" aria-pressed="false"><x-icon name="eye" />Maintiens</button>
            @else
                <button type="button" class="btn btn-sm" data-reveal-toggle="log" data-show="Afficher les secrets" data-hide="Masquer" aria-pressed="false">Afficher les secrets</button>
            @endif
        @endif
    </div>
    @if ($events->isEmpty())
        <p class="mt-3 text-sm text-label">Rien pour l'instant.</p>
    @else
        <ul class="log mt-2">
            @foreach ($events as $event)
                @php
                    $secret = $masked && $event->visibility === 'master';
                    $private = $masked && $event->visibility === 'player';
                @endphp
                <li @class(['log-secret' => $event->visibility === 'master', 'log-mine' => $event->visibility === 'player'])
                    @if ($secret) data-reveal="{{ $reveal ?? 'log' }}" data-revealed="false" @endif>
                    <span class="log-day">{{ $event->day_number > 0 ? 'J'.$event->day_number : '·' }}</span>
                    @if ($secret)
                        <span class="min-w-0" data-secret><x-event-text :event="$event" /></span>
                        <span class="log-masked" data-mask><x-icon name="lock" class="mr-1 size-3.5 -translate-y-px" />Secret du maître, masqué</span>
                    @elseif ($private)
                        <span class="min-w-0 log-private"><x-icon name="lock" class="mr-1 size-3.5 -translate-y-px" /><span class="sr-only">Pour toi seul : </span><x-event-text :event="$event" /></span>
                        <span class="log-masked log-private-mask">Info pour toi seul : maintiens ta fiche pour la lire</span>
                    @else
                        <span class="min-w-0"><x-event-text :event="$event" /></span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
