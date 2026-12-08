{{--
    La carte du village, une clairière dans la forêt : chaque joueur est une maison numérotée, éclairée tant qu'il vit.
    Variables :
      $seats      places (GamePlayer ou numéro de place libre)
      $phase      phase affichée (waiting, intro, night, day, vote, tie, hunter, dusk, ended)
      $pick       null, ou ['form' => id du formulaire, 'name' => target|targets[], 'multi' => bool,
                  'options' => ids désignables, 'selected' => ids déjà choisis]
      $roleOf     fn (GamePlayer) => bool : afficher le rôle de ce joueur
      $notes      bouton de note de suspicion (privée)
      $marks      [id joueur => nombre] : marques discrètes (votes des alliés, décompte)
      $mayorId    id du maire en vie (null : pas de maire)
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
        in_array($phase, ['election', 'mayor'], true) => 'Jour '.$game->day_number.' · élection du maire',
        $phase === 'vote' => 'Jour '.$game->day_number.' · vote',
        $phase === 'tie' => 'Jour '.$game->day_number.' · égalité',
        default => 'Jour '.$game->day_number,
    };
    $marks ??= [];
    $notes ??= false;
    $fireflies ??= null;
    $mayorId ??= null;
    $roleOf ??= fn ($p) => false;
    $defaultAvatar = asset('images/default-avatar.svg');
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
    {{-- Le terrain : une clairière éclairée par la lune, cernée de sapins noirs. Des yeux s'ouvrent dans les arbres la nuit. --}}
    @php
        // Sapins placés « au hasard » mais toujours au même endroit (pas de saut à chaque rafraîchissement).
        $seed = 11;
        $rand = function () use (&$seed): float {
            $seed = ($seed * 9301 + 49297) % 233280;

            return $seed / 233280;
        };
        $pine = function (float $x, float $y, float $h): string {
            $w = $h * 0.46;
            $p = fn (float $dx, float $dy) => round($x + $dx * $w, 1).' '.round($y - $dy * $h, 1);

            return 'M'.$p(0, 1).'L'.$p(.3, .66).'L'.$p(.17, .66).'L'.$p(.42, .34).'L'.$p(.25, .34).'L'.$p(.5, .04)
                .'L'.$p(.06, .04).'L'.$p(.06, -.06).'L'.$p(-.06, -.06).'L'.$p(-.06, .04).'L'.$p(-.5, .04)
                .'L'.$p(-.25, .34).'L'.$p(-.42, .34).'L'.$p(-.17, .66).'L'.$p(-.3, .66).'Z';
        };
        $rows = ['back' => [], 'front' => []];
        foreach (['back' => [0.72, -34], 'front' => [1, 0]] as $depth => [$scale, $lift]) {
            for ($x = -30; $x <= 1030; $x += 30 + $rand() * 16) {
                $rows[$depth][] = $pine($x, 100 + $lift * .3 + $rand() * 10, (48 + $rand() * 46) * $scale);
                $rows[$depth][] = $pine($x + 12, 712 + $lift * .6 - $rand() * 26, (100 + $rand() * 80) * $scale);
            }
            for ($y = 90; $y <= 700; $y += 34 + $rand() * 18) {
                $edge = 1 - min(1, abs($y - 380) / 330); // moins de sapins au milieu des côtés, là où sont les maisons
                $rows[$depth][] = $pine(-20 + $rand() * (140 - 80 * $edge), $y, (90 + $rand() * 60) * $scale);
                $rows[$depth][] = $pine(1020 - $rand() * (140 - 80 * $edge), $y + 10, (90 + $rand() * 60) * $scale);
            }
        }
        // Lisières gauche et droite, dessinées à part : sur une carte en portrait (téléphone), le terrain est rogné sur les côtés.
        $edges = ['left' => ['back' => [], 'front' => []], 'right' => ['back' => [], 'front' => []]];
        foreach (['back' => [0.75, 26], 'front' => [1, 0]] as $depth => [$scale, $inset]) {
            for ($y = 120; $y <= 740; $y += 30 + $rand() * 16) {
                $x = -10 + $inset + $rand() * 70;
                $edges['left'][$depth][] = $pine($x, $y, (80 + $rand() * 60) * $scale);
                $edges['right'][$depth][] = $pine(180 - $x - $rand() * 10, $y + 14, (80 + $rand() * 60) * $scale);
            }
        }
    @endphp
    <svg class="map-terrain" viewBox="0 0 1000 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <radialGradient id="map-clearing" cx="50%" cy="54%" r="55%">
                <stop offset="0" style="stop-color: var(--map-clearing)"/>
                <stop offset="1" style="stop-color: var(--map-ground)"/>
            </radialGradient>
            <radialGradient id="map-halo">
                <stop offset="0" style="stop-color: var(--map-moon)" stop-opacity=".32"/>
                <stop offset=".35" style="stop-color: var(--map-moon)" stop-opacity=".09"/>
                <stop offset="1" style="stop-color: var(--map-moon)" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="map-fog">
                <stop offset="0" style="stop-color: var(--map-fog)" stop-opacity=".5"/>
                <stop offset="1" style="stop-color: var(--map-fog)" stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="map-floor" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" style="stop-color: var(--map-forest)"/>
                <stop offset=".35" style="stop-color: var(--map-forest)" stop-opacity=".85"/>
                <stop offset="1" style="stop-color: var(--map-forest)" stop-opacity="0"/>
            </linearGradient>
            <radialGradient id="map-vignette" cx="50%" cy="52%" r="72%">
                <stop offset=".55" stop-color="#000" stop-opacity="0"/>
                <stop offset="1" stop-color="#000" stop-opacity=".78"/>
            </radialGradient>
        </defs>
        <rect width="1000" height="700" fill="url(#map-clearing)"/>

        {{-- La lune et son halo --}}
        <g class="map-moon">
            <circle cx="700" cy="50" r="230" fill="url(#map-halo)"/>
            <circle cx="700" cy="50" r="28" fill="var(--map-moon)"/>
            <g fill="var(--map-ground)" opacity=".14">
                <circle cx="691" cy="43" r="6.5"/><circle cx="711" cy="57" r="4.2"/><circle cx="696" cy="63" r="2.8"/>
            </g>
        </g>

        {{-- Rivière (un reflet de lune court dessus) et chemins vers la place --}}
        <path d="M-20 430c90-30 150 10 230-10s120-90 220-80 150 70 250 60 160-90 340-70" fill="none" stroke="var(--map-river)" stroke-width="18" stroke-linecap="round"/>
        <path d="M-20 430c90-30 150 10 230-10s120-90 220-80 150 70 250 60 160-90 340-70" fill="none" stroke="var(--map-moon)" stroke-width="1.6" stroke-dasharray="3 26 9 40" opacity=".35"/>
        <g fill="none" stroke="var(--map-road)" stroke-width="6" stroke-linecap="round">
            <path d="M500 380 500 -10M500 380 1010 300M500 380 -10 330M500 380 320 710M500 380 720 710"/>
        </g>
        <ellipse cx="500" cy="380" rx="80" ry="56" fill="var(--map-clearing)" stroke="var(--map-road)" stroke-width="4"/>
        <circle cx="500" cy="380" r="10" fill="var(--map-ground)" stroke="var(--map-label)" stroke-width="2"/>
        <text x="500" y="414" text-anchor="middle" fill="var(--map-label)" font-size="13" letter-spacing="4" style="font-family: var(--font-display); text-transform: uppercase">Place</text>

        {{-- La forêt : un rang lointain éclairé par la lune, puis les sapins noirs au premier plan --}}
        <path class="map-pines-back" d="{{ implode('', $rows['back']) }}" fill="var(--map-forest-edge)"/>
        {{-- Le sous-bois au pied des sapins du fond : ils ont un sol où se tenir --}}
        <rect x="-10" y="90" width="1020" height="80" fill="url(#map-floor)"/>
        <path d="{{ implode('', $rows['front']) }}" fill="var(--map-forest)"/>

        {{-- Des yeux dans les arbres (la nuit seulement) --}}
        <g class="map-eyes" fill="var(--map-eyes)">
            @foreach ([[92, 236, 0], [928, 520, 2.6], [212, 650, 5.1], [858, 150, 1.4], [300, 58, 3.8], [60, 560, 6.3]] as [$ex, $ey, $delay])
                <g style="--d: {{ $delay }}s">
                    <ellipse cx="{{ $ex }}" cy="{{ $ey }}" rx="4.2" ry="2.2" transform="rotate(8 {{ $ex }} {{ $ey }})"/>
                    <ellipse cx="{{ $ex + 14 }}" cy="{{ $ey + 1 }}" rx="4.2" ry="2.2" transform="rotate(-8 {{ $ex + 14 }} {{ $ey + 1 }})"/>
                </g>
            @endforeach
        </g>

        {{-- Brume basse --}}
        <g class="map-fog">
            <ellipse cx="260" cy="560" rx="420" ry="90" fill="url(#map-fog)"/>
            <ellipse cx="760" cy="470" rx="380" ry="70" fill="url(#map-fog)"/>
            <ellipse cx="480" cy="660" rx="520" ry="80" fill="url(#map-fog)"/>
        </g>

        <rect width="1000" height="700" fill="url(#map-vignette)"/>
    </svg>
    @foreach (['left' => ['xMinYMid', 70, 430], 'right' => ['xMaxYMid', 92, 452]] as $side => [$align, $ex, $ey])
        <svg class="map-edge map-edge-{{ $side }}" viewBox="0 0 180 700" preserveAspectRatio="{{ $align }} slice" aria-hidden="true">
            <path d="{{ implode('', $edges[$side]['back']) }}" fill="var(--map-forest-edge)"/>
            <path d="{{ implode('', $edges[$side]['front']) }}" fill="var(--map-forest)"/>
            <g class="map-eyes" fill="var(--map-eyes)">
                <g style="--d: {{ $side === 'left' ? 1.1 : 4.4 }}s">
                    <ellipse cx="{{ $ex }}" cy="{{ $ey }}" rx="4.2" ry="2.2"/><ellipse cx="{{ $ex + 14 }}" cy="{{ $ey + 1 }}" rx="4.2" ry="2.2"/>
                </g>
            </g>
        </svg>
    @endforeach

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
                           form="{{ $pick['form'] }}" class="sr-only" data-seat-input data-label="n°{{ $seat->number }} {{ $seat->display_name }}"
                           @if ($pick['multi']) data-max="{{ $pick['max'] }}" @endif
                           @checked(in_array($seat->id, $pick['selected'], true))>
                @endif
                <span class="house-plot">
                    <span class="house-number">{{ $seat->number }}</span>
                    @if ($seat->avatar_url === $defaultAvatar)
                        {{-- Sans photo : la maison elle-même, fenêtre à la bougie (éteinte si l'habitant est mort). --}}
                        <svg class="house-cottage" viewBox="0 0 48 48" role="img" aria-label="Maison de {{ $seat->display_name }}">
                            <path d="M9 23 24 10l15 13v17H9z" fill="currentColor"/>
                            <path d="M6 24 24 8.5 42 24" fill="none" stroke="var(--color-contour)" stroke-width="2" stroke-linejoin="round"/>
                            <path d="M31 13v-4h4v7.5" fill="currentColor"/>
                            <rect class="house-window" x="19" y="25" width="10" height="9" rx=".8"/>
                            <path d="M24 25v9M19 29.5h10" stroke="currentColor" stroke-width="1.4"/>
                        </svg>
                    @else
                        <img src="{{ $seat->avatar_url }}" alt="Avatar de {{ $seat->display_name }}" width="256" height="256" decoding="async">
                    @endif
                    @unless ($seat->is_alive)
                        <x-icon name="grave" class="house-dead-sign" />
                    @endunless
                    @if (isset($marks[$seat->id]))
                        <span class="house-ticks" title="{{ $marks[$seat->id] }} marque(s)">{{ $marks[$seat->id] }}</span>
                    @endif
                    <svg class="house-mark" viewBox="0 0 100 100" fill="currentColor" aria-hidden="true">
                        {{-- Trois coups de griffe --}}
                        <path d="M12 12Q38 36 50 84Q30 52 12 12Z"/><path d="M29 3Q63 30 75 95Q44 50 29 3Z"/><path d="M53 13Q79 36 89 74Q69 48 53 13Z"/>
                    </svg>
                    @if ($notes && $seat->is_alive && ! $isMe)
                        <button type="button" class="seat-note" data-note-for="{{ $seat->id }}" data-empty="true"
                                title="Ma note sur {{ $seat->display_name }} (visible par moi seul)" aria-label="Note sur {{ $seat->display_name }}">
                            <x-icon name="pencil" class="size-3.5" />
                        </button>
                    @endif
                </span>
                <span class="house-name" title="{{ $seat->display_name }}">{{ $seat->display_name }}{{ $isMe ? ' · toi' : '' }}</span>
                @if ($seat->id === $mayorId)
                    <span class="house-role"><x-icon name="trophy" class="size-4" />Maire</span>
                @endif
                @if ($seat->role && $roleOf($seat))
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

    <p class="map-scale tabular">{{ $count }} maisons</p>
    @if ($fireflies)
        <p class="firefly-score"><x-icon name="firefly" class="size-4" /><span data-firefly-score>0</span> luciole(s)</p>
    @endif
</section>
