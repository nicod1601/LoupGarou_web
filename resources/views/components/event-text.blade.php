{{-- Texte d'une annonce du journal : l'emoji que le moteur met en tête devient un pictogramme de la carte. --}}
@props(['event'])
@php
    $text = $event->message;
    $icon = null;
    foreach (['🌙' => 'moon', '☀' => 'sun', '🗳' => 'ballot', '🎖' => 'trophy', '🏆' => 'trophy', '☠' => 'grave', '💔' => 'grave', '🏹' => 'bow', '✨' => 'replay', '🐦' => 'eye', '🐻' => 'warning', '👴' => 'warning', '🤪' => 'info'] as $emoji => $name) {
        if (str_starts_with($text, $emoji)) {
            $icon = $name;
            break;
        }
    }
    $text = trim(preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', '', $text));
@endphp
@if ($event->visibility === 'master')<x-icon name="lock" class="mr-1 size-3.5 -translate-y-px" /><span class="sr-only">Secret : </span>@elseif ($icon)<x-icon :name="$icon" class="mr-1 size-3.5 -translate-y-px text-label" />@endif{{ $text }}
