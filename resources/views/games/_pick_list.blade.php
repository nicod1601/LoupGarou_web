{{-- Mode Table : désigner un joueur en touchant son nom (grandes cibles pour le téléphone). $prompt vient de GameView::prompt(). --}}
@php
    $multi = $prompt['max'] > 1;
    $selected = array_values(array_map('intval', $prompt['selected']));
@endphp
<ul class="pick-list" role="list">
    @foreach ($prompt['options'] as $option)
        <li>
            <label class="pick-row" data-seat-number="{{ $option->number }}">
                <input type="{{ $multi ? 'checkbox' : 'radio' }}" name="{{ $multi ? 'targets[]' : 'target' }}" value="{{ $option->id }}"
                       class="sr-only" data-seat-input data-label="n°{{ $option->number }} {{ $option->display_name }}"
                       @if ($multi) data-max="{{ $prompt['max'] }}" @endif
                       @checked(in_array($option->id, $selected, true))>
                <span class="seat-number">{{ $option->number }}</span>
                <img src="{{ $option->avatar_url }}" alt="" class="size-9 shrink-0 rounded-full object-cover">
                <span class="min-w-0 flex-1 truncate font-semibold">{{ $option->display_name }}</span>
                @if (isset($prompt['marks'][$option->id]))
                    <span class="house-ticks static" title="{{ $prompt['marks'][$option->id] }} marque(s)">{{ $prompt['marks'][$option->id] }}</span>
                @endif
                <x-icon name="check" class="pick-row-check" />
            </label>
        </li>
    @endforeach
</ul>
