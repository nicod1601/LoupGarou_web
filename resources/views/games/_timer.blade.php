{{-- Compte à rebours ($timer : GameView::clock()) : une échelle graphique qui se vide. Le décompte tourne en JavaScript (resources/js/app.js). --}}
<div class="panel timer" data-timer data-ends-at="{{ $timer['ends_at'] }}" data-total="{{ $timer['seconds'] }}" role="timer">
    <x-icon name="clock" class="size-7 text-lamp" />
    <div class="min-w-0 flex-1">
        <p class="timer-label">{{ $timer['label'] }}</p>
        <div class="timer-bar"><span data-timer-bar style="width: 100%"></span></div>
    </div>
    <span class="timer-text" data-timer-text>{{ intdiv($timer['seconds'], 60) }}:{{ str_pad((string) ($timer['seconds'] % 60), 2, '0', STR_PAD_LEFT) }}</span>
</div>
