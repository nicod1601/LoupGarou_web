{{-- Carnet de bord de la partie : $events (du plus récent au plus ancien). --}}
<section class="panel">
    <h2 class="section-title flex items-center gap-2"><x-icon name="scroll" class="size-4" />Annonces du village</h2>
    @if ($events->isEmpty())
        <p class="mt-3 text-sm text-label">Rien pour l'instant.</p>
    @else
        <ul class="log mt-2">
            @foreach ($events as $event)
                <li @class(['log-secret' => $event->visibility === 'master', 'log-mine' => $event->visibility === 'player'])>
                    <span class="log-day">{{ $event->day_number > 0 ? 'J'.$event->day_number : '·' }}</span>
                    <span class="min-w-0">
                        <x-event-text :event="$event" />
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
