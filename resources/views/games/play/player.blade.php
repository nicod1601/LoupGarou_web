{{-- Légende d'un joueur : sa fiche (cachée), ses infos secrètes, puis ce qu'il doit faire maintenant. --}}
@php $prompt = $player['prompt']; $role = $rolesConfig[$me->role] ?? []; $teamKey = $role['team'] ?? 'village'; $hide = $player['hideRole']; @endphp

@if ($player['attention'])
    {{-- Une action attend ce joueur : resources/js/app.js le prévient (vibration le jour, titre de l'onglet). --}}
    <span hidden data-attention="{{ $player['attention']['key'] }}" data-attention-night="{{ $player['attention']['night'] ? '1' : '0' }}"></span>
@endif

{{-- Fiche et infos secrètes : cachées tant que le joueur ne maintient pas la fiche appuyée. --}}
{{-- flex + gap (et non space-y) : un bloc secret masqué ne laisse aucune marge, les fiches ont toutes la même taille. --}}
<div class="flex flex-col gap-4" @if ($hide) data-hold @endif>
    <section class="panel role-card" data-team="{{ $teamKey }}" @if (! $me->is_alive) style="filter: grayscale(.7)" @endif
             @if ($hide) data-hold-trigger tabindex="0" role="button" aria-label="Maintenir appuyé pour voir ton rôle" @endif>
        @if ($hide)
            <x-role-icon role="inconnu" class="role-card-image" data-hold-mask />
            <div class="min-w-0 flex-1" data-hold-mask>
                <p class="font-display text-xl font-bold uppercase leading-tight text-lamp">Maintiens pour voir ton rôle</p>
                <p class="mt-1 text-xs leading-relaxed text-label">Garde le clic enfoncé sur cette fiche : elle se cache dès que tu relâches.</p>
            </div>
        @endif

        <x-role-icon :role="$me->role" class="role-card-image" :data-hold-secret="$hide" />
        <div class="min-w-0 flex-1" @if ($hide) data-hold-secret @endif>
            <h2 class="font-display text-[1.7rem] font-bold uppercase leading-none">{{ $me->role_label }}</h2>
            <p class="mt-1 text-xs text-label">Ton rôle · maison n°{{ $me->number }} · {{ $me->is_alive ? 'en vie' : 'éliminé' }}</p>
            @foreach ($player['status'] as $status)
                <p class="mt-1 text-xs font-semibold text-lamp">{{ $status }}</p>
            @endforeach
            @if ($player['team'])
                <p class="mt-2"><span class="team-pill">{{ $player['team'] }}</span></p>
            @endif
            <p class="mt-2 text-sm leading-relaxed text-label">{{ $role['description'] ?? '' }}</p>
            @if ($player['manual'])
                <p class="mt-2 text-xs text-label">Ce rôle se joue à la voix : le maître du jeu te dira quand et comment l'utiliser.</p>
            @endif
        </div>
    </section>

    @if (count($player['info']))
        <section class="panel space-y-2.5 text-sm" @if ($hide) data-hold-secret @endif>
            @foreach ($player['info'] as $line)
                <p class="flex items-start gap-2.5">
                    @if (isset($line['role']))
                        <x-role-icon :role="$line['role']" class="mt-0.5 size-7" />
                    @else
                        <x-icon :name="$line['icon'] ?? 'info'" class="mt-1 size-5 text-label" />
                    @endif
                    <span class="min-w-0 flex-1 pt-0.5">{{ $line['text'] }}</span>
                </p>
            @endforeach
        </section>
    @endif
</div>

{{-- Ce que je dois faire maintenant --}}
@include('games.play._prompt', ['prompt' => $prompt])

@if ($player['notes'] && ! $game->table_mode)
    <p class="flex items-start gap-2 px-1 text-xs leading-relaxed text-label">
        <x-icon name="pencil" class="mt-px size-4" />
        Le crayon sur une maison note tes soupçons (loup, innocent, doute). Ces notes restent sur cet ordinateur.
    </p>
@endif
