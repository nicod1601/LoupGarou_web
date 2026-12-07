{{--
    Pictogrammes de la carte (trait de 1,75, coins arrondis), à la place des emojis :
    <x-icon name="moon" class="size-5" />. Couleur : celle du texte (currentColor).
--}}
@props(['name'])
@php
    $paths = [
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/>',
        'dawn' => '<path d="M5 18a7 7 0 0 1 14 0"/><path d="M2.5 18h19M12 4.5v3M5.3 8.3l1.6 1.6M18.7 8.3l-1.6 1.6"/>',
        'ballot' => '<path d="M5 11h14v9H5z"/><path d="M8.5 11 13 4.5l3.5 2.3L13.5 11"/><path d="M9 15h6"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'house' => '<path d="M4 10.5 12 4l8 6.5V20H4z"/><path d="M10 20v-5h4v5"/>',
        'house-dark' => '<path d="M4 10.5 12 4l8 6.5V20H4z"/><path d="m9 12 6 6M15 12l-6 6"/>',
        'grave' => '<path d="M7 20V9a5 5 0 0 1 10 0v11"/><path d="M4.5 20h15M12 9v5M10 11h4"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'eye-off' => '<path d="M4 4l16 16"/><path d="M9.9 5.8A9.6 9.6 0 0 1 12 5.5C18 5.5 21.5 12 21.5 12a17 17 0 0 1-3 3.8M14.1 14.1A2.8 2.8 0 0 1 9.9 9.9M6.2 7.6A16.5 16.5 0 0 0 2.5 12S6 18.5 12 18.5a9 9 0 0 0 4-.9"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="9.5" rx="1.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/>',
        'flag' => '<path d="M6 21V4"/><path d="M6 4.5h11l-2.5 4 2.5 4H6"/>',
        'replay' => '<path d="M4.5 12a7.5 7.5 0 1 0 2.2-5.3"/><path d="M4.5 4.5v4h4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'cross' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'pencil' => '<path d="M4 20l1-4.5L16 4.5l3.5 3.5L8.5 19z"/><path d="M14 7l3.5 3.5"/>',
        'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'logout' => '<path d="M14 4.5H6.5v15H14"/><path d="M10.5 12H20M16.5 8.5 20 12l-3.5 3.5"/>',
        'user' => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'users' => '<circle cx="9" cy="9" r="3.3"/><path d="M3 19.5a6 6 0 0 1 12 0"/><path d="M15.5 5.8a3.3 3.3 0 0 1 0 6.4M17.5 14a6 6 0 0 1 3.5 5.5"/>',
        'ghost' => '<path d="M5.5 20.5V10a6.5 6.5 0 0 1 13 0v10.5l-2.6-2-2.2 2-1.7-2-1.7 2-2.2-2z"/><circle cx="9.7" cy="10.5" r=".6" fill="currentColor"/><circle cx="14.3" cy="10.5" r=".6" fill="currentColor"/>',
        'robot' => '<rect x="5" y="8" width="14" height="11" rx="2"/><path d="M12 4.5V8M9 12.5h.01M15 12.5h.01M9.5 16h5"/><circle cx="12" cy="4" r=".8" fill="currentColor"/>',
        'compass' => '<circle cx="12" cy="12" r="8.5"/><path d="m14.8 9.2-1.6 4-4 1.6 1.6-4z"/>',
        'dice' => '<rect x="4.5" y="4.5" width="15" height="15" rx="2.5"/><circle cx="9" cy="9" r=".9" fill="currentColor"/><circle cx="15" cy="15" r=".9" fill="currentColor"/><circle cx="15" cy="9" r=".9" fill="currentColor"/><circle cx="9" cy="15" r=".9" fill="currentColor"/>',
        'scroll' => '<path d="M7 4.5h11v12.5a2.5 2.5 0 0 1-2.5 2.5H6"/><path d="M7 4.5A2.5 2.5 0 0 0 4.5 7v1.5H7M6 19.5A2.5 2.5 0 0 1 3.5 17v-1.5h9.5V17a2.5 2.5 0 0 0 2.5 2.5"/><path d="M10 9h5M10 12h5"/>',
        'trophy' => '<path d="M8 4.5h8v5a4 4 0 0 1-8 0z"/><path d="M8 6.5H5v1.5a3 3 0 0 0 3 3M16 6.5h3v1.5a3 3 0 0 1-3 3M12 13.5V17M8.5 20h7M9.5 17h5v3h-5z"/>',
        'target' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r=".8" fill="currentColor"/>',
        'hourglass' => '<path d="M7 3.5h10M7 20.5h10M8 3.5c0 5 8 5 8 0M8 20.5c0-5 8-5 8 0M8 3.5c0 4 4 6 4 8.5S8 16.5 8 20.5M16 3.5c0 4-4 6-4 8.5s4 4.5 4 8.5"/>',
        'scale' => '<path d="M12 4v16M7 20h10M5 7h14"/><path d="m5 7-2.5 6a2.5 2.5 0 0 0 5 0zM19 7l-2.5 6a2.5 2.5 0 0 0 5 0z"/>',
        'bow' => '<path d="M6 3.5c6 3 8.5 8.5 8.5 8.5S12 17.5 6 20.5"/><path d="M6 3.5v17M4 12h16.5M17.5 9l3 3-3 3"/>',
        'firefly' => '<circle cx="12" cy="12" r="2.5" fill="currentColor"/><path d="M12 4v2.5M12 17.5V20M4 12h2.5M17.5 12H20M6.3 6.3l1.8 1.8M15.9 15.9l1.8 1.8M6.3 17.7l1.8-1.8M15.9 8.1l1.8-1.8"/>',
        'rock' => '<path d="M7 11.5V9.5a1.5 1.5 0 0 1 3 0v1M10 10V8.5a1.5 1.5 0 0 1 3 0V10M13 10V9a1.5 1.5 0 0 1 3 0v2M16 11a1.5 1.5 0 0 1 3 0v3a6 6 0 0 1-6 6h-1a6 6 0 0 1-5.6-3.8L5 13.5a1.6 1.6 0 0 1 2.8-1.5L9 14"/>',
        'paper' => '<path d="M8 12V5.5a1.5 1.5 0 0 1 3 0V11M11 10.5V4a1.5 1.5 0 0 1 3 0v7M14 10.5V5.5a1.5 1.5 0 0 1 3 0V13M17 9.5a1.5 1.5 0 0 1 3 0V14a7 7 0 0 1-7 7 6.5 6.5 0 0 1-5.4-2.9L4.2 13a1.6 1.6 0 0 1 2.7-1.7L8 13"/>',
        'scissors' => '<circle cx="6.5" cy="17" r="2.7"/><circle cx="6.5" cy="7" r="2.7"/><path d="M8.7 8.6 20 17M8.7 15.4 20 7"/>',
        'shield' => '<path d="M12 3.5 19 6v5.5c0 4.5-3 7.6-7 9-4-1.4-7-4.5-7-9V6z"/>',
        'warning' => '<path d="M12 4 2.8 19.5h18.4z"/><path d="M12 10v4.5M12 17.2v.1"/>',
        'info' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.5M12 7.8v.1"/>',
        'trash' => '<path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>',
        'play' => '<path d="M7 4.5v15L19.5 12z"/>',
        'phone' => '<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/>',
        'hand' => '<path d="M9 11V5a1.5 1.5 0 0 1 3 0v5M12 10V4a1.5 1.5 0 0 1 3 0v6M15 10V6a1.5 1.5 0 0 1 3 0v7a7 7 0 0 1-7 7h-.5a6 6 0 0 1-4.8-2.4L3.4 14a1.5 1.5 0 0 1 2.3-1.9L9 15V11"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/>',
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes->class(['icon']) }}>{!! $paths[$name] ?? '' !!}</svg>
