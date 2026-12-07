{{--
    La carte du village : chaque joueur est une maison numérotée, éclairée tant qu'il vit.
    Variables :
      $seats      places (GamePlayer ou numéro de place libre)
      $phase      phase affichée (waiting, intro, night, day, vote, tie, hunter, dusk, ended)
      $pick       null, ou ['form' => id du formulaire, 'name' => target|targets[], 'multi' => bool,
                  'options' => ids désignables, 'selected' => ids déjà choisis]
      $roleOf     fn (GamePlayer) => bool : afficher le rôle de ce joueur
      $notes      bouton de note de suspicion (privée)
      $marks      [id joueur => nombre] : marques discrètes (votes des alliés, décompte)
      $fireflies  clé du jeu des lucioles (null : pas de lucioles)
--}}
@php
    $pick ??= null;
    // L'inscription de la carte : la phase, lisible de loin.
    $inscription = match (true) {
        $phase === 'waiting' => 'Le village attend ses habitants',
        $phase === 'ended' => 'Fin de la partie',
        $phase === 'night' => 'Nuit '.$game->day_number,
        in_array($phase, ['intro', 'dusk'], true) => 'La nuit va tomber',
        $phase === 'vote' => 'Jour '.$game->day_number.' · vote',
        $phase === 'tie' => 'Jour '.$game->day_number.' · égalité',
        default => 'Jour '.$game->day_number,
    };
    $marks ??= [];
    $notes ??= false;
    $fireflies ??= null;
    $roleOf ??= fn ($p) => false;
    $count = $seats->count();
    $double = $count > 14;
    $small = $count > 10;

    // Les maisons entourent la place du village (deux rangs au-delà de 14 joueurs).
    $positions = $seats->values()->map(function ($seat, int $i) use ($count, $double) {
        $ring = $double ? $i % 2 : 0;
        $perRing = $double ? (int) ceil($count / 2) : $count;
        $index = $double ? intdiv($i, 2) : $i;
        $angle = deg2rad(-90 + (360 / max(1, $perRing)) * $index + ($ring ? 180 / max(1, $perRing) : 0));
        [$rx, $ry] = $double ? ($ring ? [27, 24] : [41, 38]) : [37, 34];

        return ['x' => round(50 + $rx * cos($angle), 2), 'y' => round(53 + $ry * sin($angle), 2)];
    });
@endphp
<section class="map" data-phase="{{ $phase }}" aria-label="Carte du village"
         @if ($fireflies) data-fireflies="{{ $fireflies }}" data-firefly-area @endif>
    {{-- Le terrain : prés, forêts, rivière, courbes de niveau et chemins vers la place. --}}
    <svg class="map-terrain" viewBox="0 0 1000 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <rect width="1000" height="700" fill="var(--map-ground)"/>
        <path d="M0 0h1000v700H0z" fill="var(--map-meadow)" opacity=".5"/>
        <g fill="var(--map-forest)" stroke="var(--map-forest-edge)" stroke-width="2">
            <path d="M-10-10h330c-20 40 10 70-30 110-30 30-90 10-120 50-30 40-60 60-110 40-40-16-50 10-70 20z"/>
            <path d="M1010 470c-60-10-90 30-140 40s-70 60-60 110 30 70 10 90h190z"/>
            <path d="M700-10h310v150c-40 20-70-20-120 0s-60 50-110 30-60-60-60-100 0-50-20-80z"/>
            <path d="M-10 520c50-20 80 20 120 10s40 60 90 80 50 70 40 100H-10z"/>
        </g>
        <g fill="none" stroke="var(--map-forest-edge)" stroke-width="1.2" opacity=".55">
            @foreach ([[60, 40], [130, 70], [210, 30], [90, 120], [780, 40], [860, 80], [930, 30], [900, 560], [960, 620], [60, 600], [120, 660]] as [$tx, $ty])
                <path d="M{{ $tx }} {{ $ty + 9 }}l7-14 7 14z"/>
            @endforeach
        </g>
        <path d="M-20 420c90-30 150 10 230-10s120-90 220-80 150 70 250 60 160-90 340-70" fill="none" stroke="var(--map-river)" stroke-width="16" stroke-linecap="round" opacity=".75"/>
        <path d="M-20 420c90-30 150 10 230-10s120-90 220-80 150 70 250 60 160-90 340-70" fill="none" stroke="var(--map-ground)" stroke-width="3" stroke-dasharray="2 18" opacity=".5"/>
        <g fill="none" stroke="var(--map-contour)" stroke-width="1.2">
            <path d="M560 160c80-40 200-20 230 40s-30 120-120 120-170-30-170-80 20-60 60-80z"/>
            <path d="M590 178c60-28 150-14 172 30s-22 88-90 88-126-22-126-58 14-44 44-60z"/>
            <path d="M620 196c40-18 100-10 114 20s-14 58-60 58-84-14-84-38 10-30 30-40z"/>
            <path d="M120 250c60-50 180-60 220-10s-10 100-90 110-160-50-130-100z"/>
            <path d="M150 262c40-32 120-40 146-8s-6 66-60 72-106-32-86-64z"/>
            <path d="M380 600c60-40 170-40 210 0s-20 90-110 90-150-50-100-90z"/>
        </g>
        {{-- Champs hachurés et bâtiments isolés : la matière d'une vraie carte. --}}
        <defs>
            <pattern id="map-field" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(35)">
                <path d="M0 0v8" stroke="var(--map-contour)" stroke-width="1.4"/>
            </pattern>
        </defs>
        <g fill="url(#map-field)" stroke="var(--map-contour)" stroke-width="1.2">
            <path d="M340 70h120l-10 120H330z"/><path d="M560 470l130-20 30 110-140 20z"/><path d="M180 470l110 10-20 90-110-20z"/><path d="M760 200l130 10-10 70-120-10z"/>
        </g>
        <g fill="var(--map-contour)">
            <rect x="472" y="210" width="14" height="10"/><rect x="520" y="226" width="10" height="14"/><rect x="300" y="352" width="12" height="9"/><rect x="684" y="330" width="14" height="10"/>
            <rect x="430" y="560" width="10" height="13"/><rect x="600" y="600" width="13" height="10"/><rect x="852" y="300" width="12" height="12"/><rect x="128" y="320" width="13" height="10"/>
        </g>
        <g fill="none" stroke="var(--map-road)" stroke-width="5" stroke-linecap="round">
            <path d="M500 370 500 -10M500 370 1010 300M500 370 -10 330M500 370 320 710M500 370 720 710"/>
        </g>
        <g fill="none" stroke="var(--map-ground)" stroke-width="1.4" stroke-dasharray="6 7" opacity=".7">
            <path d="M500 370 500 -10M500 370 1010 300M500 370 -10 330M500 370 320 710M500 370 720 710"/>
        </g>
        <ellipse cx="500" cy="370" rx="78" ry="56" fill="var(--map-ground)" stroke="var(--map-road)" stroke-width="4"/>
        <circle cx="500" cy="370" r="9" fill="none" stroke="var(--map-label)" stroke-width="2"/>
        <text x="500" y="404" text-anchor="middle" fill="var(--map-label)" font-size="14" letter-spacing="3" style="font-family: var(--font-display); text-transform: uppercase">Place</text>
        <text x="120" y="472" fill="var(--map-river)" font-size="17" font-style="italic" style="font-family: Georgia, serif">la Rivière</text>
        <text x="790" y="58" fill="var(--map-label)" font-size="15" letter-spacing="4" opacity=".8" style="font-family: var(--font-display)">BOIS NOIR</text>
        <text x="70" y="575" fill="var(--map-label)" font-size="15" letter-spacing="4" opacity=".8" style="font-family: var(--font-display)">LES COMBES</text>
        {{-- Rose des vents --}}
        <g transform="translate(940 380)" fill="none" stroke="var(--map-label)" stroke-width="1.4" opacity=".75">
            <circle r="22"/><path d="M0-34 6 0 0 34-6 0z" fill="var(--map-label)" fill-opacity=".35"/><path d="M-34 0h68"/>
            <text y="-40" text-anchor="middle" fill="var(--map-label)" stroke="none" font-size="13" style="font-family: var(--font-display)">N</text>
        </g>
    </svg>

    <div class="map-overlay">
        <p class="map-place">{{ $inscription }}</p>
    </div>

    @foreach ($seats->values() as $i => $seat)
        @php
            $pos = $positions[$i];
            $style = "left: {$pos['x']}%; top: {$pos['y']}%; --i: {$i}";
        @endphp
        @if ($seat instanceof \App\Models\GamePlayer)
            @php
                $isMe = $seat->user_id === auth()->id();
                $canPick = $pick && in_array($seat->id, $pick['options'], true);
                $tag = $canPick ? 'label' : 'div';
            @endphp
            <{{ $tag }} @class(['house', 'house-me' => $isMe, 'house-dead' => ! $seat->is_alive, 'house-pick' => $canPick, 'scale-[.85]' => $small])
                style="{{ $style }}" @if ($canPick) data-seat-number="{{ $seat->number }}" @endif
                @if (isset($marks[$seat->id])) data-marks="{{ $marks[$seat->id] }}" @endif>
                @if ($canPick)
                    <input type="{{ $pick['multi'] ? 'checkbox' : 'radio' }}" name="{{ $pick['name'] }}" value="{{ $seat->id }}"
                           form="{{ $pick['form'] }}" class="sr-only" data-seat-input data-label="n°{{ $seat->number }} {{ $seat->user->pseudo }}"
                           @if ($pick['multi']) data-max="{{ $pick['max'] }}" @endif
                           @checked(in_array($seat->id, $pick['selected'], true))>
                @endif
                <span class="house-plot">
                    <span class="house-number">{{ $seat->number }}</span>
                    <img src="{{ $seat->user->avatar_url }}" alt="Avatar de {{ $seat->user->pseudo }}">
                    @unless ($seat->is_alive)
                        <x-icon name="grave" class="house-dead-sign" />
                    @endunless
                    @if (isset($marks[$seat->id]))
                        <span class="house-ticks" title="{{ $marks[$seat->id] }} marque(s)">{{ $marks[$seat->id] }}</span>
                    @endif
                    <svg class="house-mark" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
                        <path d="M52 5c27-1 44 19 43 44-1 27-20 46-46 45C22 93 4 73 6 47 8 22 27 7 58 9"/>
                    </svg>
                    @if ($notes && $seat->is_alive && ! $isMe)
                        <button type="button" class="seat-note" data-note-for="{{ $seat->id }}" data-empty="true"
                                title="Ma note sur {{ $seat->user->pseudo }} (visible par moi seul)" aria-label="Note sur {{ $seat->user->pseudo }}">
                            <x-icon name="pencil" class="size-3.5" />
                        </button>
                    @endif
                </span>
                <span class="house-name" title="{{ $seat->user->pseudo }}">{{ $seat->user->pseudo }}{{ $isMe ? ' · toi' : '' }}</span>
                @if ($seat->role && ($roleOf($seat) || ! $seat->is_alive))
                    <span class="house-role"><x-role-icon :role="$seat->role" class="size-4" />{{ $seat->role_label }}</span>
                @endif
            </{{ $tag }}>
        @else
            <div @class(['house house-empty', 'scale-[.85]' => $small]) style="{{ $style }}">
                <span class="house-plot">
                    <span class="house-number">{{ $seat }}</span>
                    <x-icon name="house" class="size-7" />
                </span>
                <span class="house-name !text-label">Place libre</span>
            </div>
        @endif
    @endforeach

    <div class="map-scale"><span></span><span>{{ $count }} maisons</span></div>
    @if ($fireflies)
        <p class="firefly-score"><x-icon name="firefly" class="size-4" /><span data-firefly-score>0</span> luciole(s)</p>
    @endif
</section>
