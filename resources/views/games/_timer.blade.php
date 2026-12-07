{{-- Compte à rebours ($timer : GameView::clock()). Le décompte tourne en JavaScript (resources/js/app.js). --}}
<div class="timer mb-6" data-timer data-ends-at="{{ $timer['ends_at'] }}" data-total="{{ $timer['seconds'] }}" role="timer">
    <span class="text-2xl" aria-hidden="true">⏱️</span>
    <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-widest text-mute">
            {{ $timer['label'] }}
        </p>
        <div class="timer-bar mt-1.5"><span data-timer-bar style="width: 100%"></span></div>
    </div>
    <span class="timer-text" data-timer-text>{{ intdiv($timer['seconds'], 60) }}:{{ str_pad((string) ($timer['seconds'] % 60), 2, '0', STR_PAD_LEFT) }}</span>
</div>
