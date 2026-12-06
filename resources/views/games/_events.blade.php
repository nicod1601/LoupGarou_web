{{-- Journal de la partie : $events (du plus récent au plus ancien), $isMaster --}}
<div class="panel">
    <h2 class="font-display text-lg font-semibold text-gold">Journal de la partie</h2>
    @if ($events->isEmpty())
        <p class="mt-3 text-sm text-mute">Rien pour l'instant.</p>
    @else
        <ul class="mt-3 max-h-80 space-y-2 overflow-y-auto pr-1 text-sm">
            @foreach ($events as $event)
                <li @class([
                    'rounded-lg border px-3 py-2',
                    'border-line bg-panel-2' => $event->visibility === 'public',
                    'border-gold/40 bg-gold/5 text-gold' => $event->visibility === 'master',
                    'border-blood/40 bg-blood/10 text-red-200' => $event->visibility === 'player',
                ])>
                    @if ($event->day_number > 0)
                        <span class="mr-1 text-xs text-mute">J{{ $event->day_number }}</span>
                    @endif
                    @if ($event->visibility === 'master')<span class="mr-1 text-xs">🔒 secret</span>@endif
                    {{ $event->message }}
                </li>
            @endforeach
        </ul>
    @endif
</div>
