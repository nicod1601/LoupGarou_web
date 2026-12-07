{{-- Maître du jeu : lancer / arrêter le minuteur du débat ou du vote (affiché sur tous les écrans). --}}
<div class="mt-4 flex flex-wrap items-center gap-2">
    <span class="flex items-center gap-1.5 text-sm text-label"><x-icon name="clock" class="size-4" />Minuteur</span>
    @foreach (config('loupgarou.timers') as $seconds)
        <form method="POST" action="{{ route('games.master.timer', $game) }}">@csrf
            <input type="hidden" name="seconds" value="{{ $seconds }}">
            <button class="btn btn-sm">{{ $seconds % 60 ? $seconds.' s' : ($seconds / 60).' min' }}</button>
        </form>
    @endforeach
    @if ($timer)
        <form method="POST" action="{{ route('games.master.timer', $game) }}">@csrf
            <input type="hidden" name="seconds" value="0">
            <button class="btn btn-danger btn-sm">Arrêter</button>
        </form>
    @endif
</div>
