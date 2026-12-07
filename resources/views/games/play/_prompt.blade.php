{{-- Ce que le joueur doit faire (ou attendre). $prompt vient de GameView::prompt(). --}}
@php $sleepAgain = $game->auto_master ? 'Tu peux te rendormir.' : 'Attends que le maître du jeu te rendorme.'; @endphp
@switch($prompt['type'])
    @case('target')
        @php $multi = $prompt['max'] > 1; @endphp
        <section class="panel panel-active">
            <p class="text-xs uppercase tracking-widest text-gold">À toi de jouer</p>
            <h3 class="mt-1 font-display text-xl font-bold sm:text-2xl">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>

            @if (! empty($prompt['allies']) && $prompt['allies']->isNotEmpty())
                <ul class="mt-3 space-y-1 rounded-lg border border-line bg-panel-2 px-3 py-2 text-xs text-mute">
                    @foreach ($prompt['allies'] as $ally)
                        <li class="flex items-center gap-2"><x-role-icon role="loup_garou" class="size-5" /> {{ $ally['player']->user->pseudo }} : {{ $ally['target'] ? '→ '.$ally['target'] : 'n\'a pas encore choisi' }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($prompt['options']->isEmpty())
                <p class="mt-4 text-sm text-mute">Personne à choisir.</p>
                @if (! empty($prompt['optional']) && ! $prompt['submitted'])
                    <form method="POST" action="{{ route('games.play', $game) }}" data-form="act" class="mt-4">@csrf
                        <button name="pass" value="1" class="btn w-full py-3">Ne rien faire</button>
                    </form>
                @endif
            @else
                <form method="POST" action="{{ route('games.play', $game) }}" data-form="act" class="mt-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($prompt['options'] as $option)
                            <label class="block cursor-pointer">
                                <input type="{{ $multi ? 'checkbox' : 'radio' }}" name="{{ $multi ? 'targets[]' : 'target' }}"
                                       value="{{ $option->id }}" class="peer sr-only"
                                       @if ($multi) data-max="{{ $prompt['max'] }}" @endif
                                       @checked(in_array($option->id, $prompt['selected']))>
                                <span class="target-card relative">
                                    <span class="target-note" data-note-show="{{ $option->id }}" hidden></span>
                                    <span class="seat-number !static !translate-x-0">{{ $option->number }}</span>
                                    <img src="{{ $option->user->avatar_url }}" alt="" class="size-14 rounded-lg border border-line object-cover sm:size-16">
                                    <span class="w-full truncate text-sm font-semibold">{{ $option->user->pseudo }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button class="btn btn-primary mt-5 w-full py-3 text-base">
                        {{ $prompt['submitted'] ? 'Modifier mon choix' : $prompt['button'] }}
                    </button>
                    {{-- Étape facultative (corbeau, loup blanc…) : on peut passer son tour. --}}
                    @if (! empty($prompt['optional']))
                        <button name="pass" value="1" formnovalidate class="btn mt-2 w-full py-2.5">Ne rien faire</button>
                    @endif
                </form>
            @endif

            @if ($prompt['submitted'] ?? false)
                <p class="mt-3 text-center text-sm text-emerald-300">✅ Choix enregistré. {{ $sleepAgain }}</p>
            @endif
            @if (! empty($prompt['result']))
                <p class="mt-3 rounded-lg border border-gold/50 bg-gold/10 px-3 py-2 text-center text-sm font-semibold text-gold">🔮 {{ $prompt['result'] }}</p>
            @endif
        </section>
        @break

    @case('camp')
        <section class="panel border-gold/60 ring-1 ring-gold/30">
            <p class="text-xs uppercase tracking-widest text-gold">À toi de jouer</p>
            <h3 class="mt-1 font-display text-2xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="act" class="mt-4 grid grid-cols-2 gap-3">
                @csrf
                @foreach (['village' => ['villageois', 'Le village'], 'loups' => ['loup_garou', 'Les loups-garous']] as $value => [$icon, $label])
                    <label class="block cursor-pointer">
                        <input type="radio" name="camp" value="{{ $value }}" class="peer sr-only" @checked($prompt['selected'] === $value)>
                        <span class="target-card py-5">@if ($icon)<x-role-icon :role="$icon" class="size-16" />@else<span class="flex size-16 items-center justify-center text-4xl">✋</span>@endif<span class="font-semibold">{{ $label }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary col-span-2 py-3 text-base">{{ $prompt['selected'] ? 'Modifier' : 'Valider' }}</button>
            </form>
            @if ($prompt['selected'])
                <p class="mt-3 text-center text-sm text-emerald-300">✅ Choix enregistré.</p>
            @endif
        </section>
        @break

    @case('infect')
        <section class="panel border-gold/60 ring-1 ring-gold/30">
            <p class="text-xs uppercase tracking-widest text-gold">À toi de jouer</p>
            <h3 class="mt-1 font-display text-2xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
            <p class="mt-3 text-sm">Victime des loups : <strong>{{ $prompt['victim'] ?? 'personne' }}</strong></p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="act" class="mt-4 grid grid-cols-2 gap-3">
                @csrf
                @foreach (['1' => ['infect_pere_des_loups', 'Infecter'], '0' => [null, 'Ne rien faire']] as $value => [$icon, $label])
                    <label class="block cursor-pointer">
                        <input type="radio" name="infect" value="{{ $value }}" class="peer sr-only" @checked($prompt['selected'] === (string) $value)>
                        <span class="target-card py-5">@if ($icon)<x-role-icon :role="$icon" class="size-16" />@else<span class="flex size-16 items-center justify-center text-4xl">✋</span>@endif<span class="font-semibold">{{ $label }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary col-span-2 py-3 text-base">{{ $prompt['selected'] !== null ? 'Modifier' : 'Valider' }}</button>
            </form>
            @if ($prompt['selected'] !== null)
                <p class="mt-3 text-center text-sm text-emerald-300">✅ Choix enregistré.</p>
            @endif
        </section>
        @break

    @case('witch')
        <section class="panel border-gold/60 ring-1 ring-gold/30">
            <p class="text-xs uppercase tracking-widest text-gold">À toi de jouer</p>
            <h3 class="mt-1 font-display text-2xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>

            <form method="POST" action="{{ route('games.play', $game) }}" data-form="act" class="mt-4 space-y-5">
                @csrf
                <div>
                    <p class="label">🧪 Potion de vie {{ $prompt['potions']['life'] ? '' : '(déjà utilisée)' }}</p>
                    @if ($prompt['victims']->isEmpty())
                        <p class="text-sm text-mute">Personne n'est attaqué cette nuit.</p>
                    @else
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="heal" value="" @checked(! $prompt['heal'])> Ne sauver personne
                            </label>
                            @foreach ($prompt['victims'] as $victim)
                                <label class="flex items-center gap-2 text-sm @unless($prompt['potions']['life']) opacity-40 @endunless">
                                    <input type="radio" name="heal" value="{{ $victim->id }}" @checked($prompt['heal'] === $victim->id) @disabled(! $prompt['potions']['life'])>
                                    Sauver <strong>n°{{ $victim->number }} {{ $victim->user->pseudo }}</strong> (attaqué cette nuit)
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <label for="poison" class="label">☠️ Potion de mort {{ $prompt['potions']['death'] ? '' : '(déjà utilisée)' }}</label>
                    <select id="poison" name="poison" class="input" @disabled(! $prompt['potions']['death'])>
                        <option value="">Empoisonner personne</option>
                        @foreach ($prompt['targets'] as $target)
                            <option value="{{ $target->id }}" @selected($prompt['poison'] === $target->id)>n°{{ $target->number }} {{ $target->user->pseudo }}</option>
                        @endforeach
                    </select>
                </div>

                <button class="btn btn-primary w-full py-3 text-base">{{ $prompt['submitted'] ? 'Modifier mon choix' : 'Valider' }}</button>
            </form>
            @if ($prompt['submitted'])
                <p class="mt-3 text-center text-sm text-emerald-300">✅ Choix enregistré. {{ $sleepAgain }}</p>
            @endif
        </section>
        @break

    @case('info')
        <section class="panel border-gold/60 ring-1 ring-gold/30">
            <p class="text-xs uppercase tracking-widest text-gold">{{ $game->auto_master ? 'Tu es réveillé' : 'Le maître du jeu t\'a réveillé' }}</p>
            <h3 class="mt-1 font-display text-2xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
            <ul class="mt-3 list-inside list-disc text-sm font-semibold">
                @foreach ($prompt['lines'] as $line) <li>{{ $line }}</li> @endforeach
            </ul>
        </section>
        @break

    @case('duel')
        <section class="panel panel-active">
            <p class="text-xs uppercase tracking-widest text-gold">À toi de jouer · manche {{ $prompt['round'] }}</p>
            <h3 class="mt-1 font-display text-xl font-bold sm:text-2xl">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="act" class="mt-4 grid grid-cols-3 gap-3">
                @csrf
                @foreach (['pierre' => ['✊', 'Pierre'], 'feuille' => ['✋', 'Feuille'], 'ciseaux' => ['✌️', 'Ciseaux']] as $value => [$icon, $label])
                    <label class="block cursor-pointer">
                        <input type="radio" name="rps" value="{{ $value }}" class="peer sr-only" @checked($prompt['selected'] === $value)>
                        <span class="target-card py-5"><span class="flex size-14 items-center justify-center text-4xl" aria-hidden="true">{{ $icon }}</span><span class="font-semibold">{{ $label }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary col-span-3 py-3 text-base">{{ $prompt['submitted'] ? 'Changer de signe' : 'Jouer' }}</button>
            </form>
            @if ($prompt['submitted'])
                <p class="mt-3 text-center text-sm text-emerald-300">✅ Signe enregistré. Résultat quand tout le monde a joué.</p>
            @endif
        </section>
        @break

    @case('sleep')
        <section class="panel text-center">
            <p class="text-5xl">🌙</p>
            <h3 class="mt-2 font-display text-2xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
        </section>
        @break

    @case('woken')
        <section class="panel text-center">
            <p class="text-5xl">👁️</p>
            <h3 class="mt-2 font-display text-xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
        </section>
        @break

    @case('dead')
        <section class="panel text-center">
            <p class="text-5xl">💀</p>
            <h3 class="mt-2 font-display text-2xl font-bold">Tu as été éliminé</h3>
            @if ($player['ghost'] ?? false)
                <p class="mt-1 text-sm text-mute">👻 Mode fantôme : tu peux maintenant voir tous les rôles et les secrets de la partie (plus bas). Ne révèle rien aux vivants !</p>
            @else
                <p class="mt-1 text-sm text-mute">Tu ne joues plus, mais tu peux suivre la partie. Ne révèle rien aux autres joueurs !</p>
            @endif
        </section>
        @break

    @case('ended')
        <section class="panel text-center">
            <p class="text-5xl">🏁</p>
            <h3 class="mt-2 font-display text-2xl font-bold">Partie terminée</h3>
            <p class="mt-1 text-sm text-mute">Tous les rôles sont révélés dans la liste des joueurs.</p>
        </section>
        @break

    @default
        <section class="panel text-center">
            <p class="text-5xl">⏳</p>
            <h3 class="mt-2 font-display text-2xl font-bold">{{ $prompt['title'] }}</h3>
            <p class="mt-1 text-sm text-mute">{{ $prompt['help'] }}</p>
        </section>
@endswitch
