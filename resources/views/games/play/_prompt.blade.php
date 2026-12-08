{{-- Ce que le joueur doit faire (ou attendre), dans la légende. $prompt vient de GameView::prompt(). --}}
@php
    // On ne parle de se rendormir que la nuit.
    $sleepAgain = match (true) {
        $game->phase !== 'night' => '',
        $game->auto_master => 'Tu peux te rendormir.',
        default => 'Attends que le maître du jeu te rendorme.',
    };
    // Un choix commencé n'est conservé que pour la même question (sinon il glisserait sur l'étape suivante).
    $formKey = implode('-', ['act', $game->day_number, $game->phase, $prompt['step'] ?? $prompt['action'] ?? $prompt['type'], $prompt['round'] ?? 0]);
@endphp
@switch($prompt['type'])
    @case('target')
        {{-- On désigne en cliquant les maisons sur la carte (elles sont liées à ce formulaire), puis on valide. --}}
        @php $multi = $prompt['max'] > 1; @endphp
        <section class="panel panel-active">
            <h2 class="prompt-title flex items-center gap-2">
                @isset($prompt['icon'])<x-icon :name="$prompt['icon']" class="size-6 text-lamp" />@endisset{{ $prompt['title'] }}
            </h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>

            @if (! empty($prompt['allies']) && $prompt['allies']->isNotEmpty())
                <ul class="mt-3 space-y-1 text-xs text-label">
                    @foreach ($prompt['allies'] as $ally)
                        <li class="flex items-center gap-2"><x-role-icon role="loup_garou" class="size-5" />{{ $ally['player']->display_name }} : {{ $ally['target'] ? '→ '.$ally['target'] : 'n\'a pas encore choisi' }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($prompt['options']->isEmpty())
                <p class="mt-4 text-sm text-label">Personne à choisir.</p>
                @if (! empty($prompt['optional']) && ! $prompt['submitted'])
                    <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4">@csrf
                        <button name="pass" value="1" class="btn w-full py-3">Ne rien faire</button>
                    </form>
                @endif
            @else
                @php
                    $emptyText = $multi ? 'Clique '.$prompt['max'].' joueurs sur la carte' : 'Clique un joueur sur la carte';
                @endphp
                <form method="POST" action="{{ route('games.play', $game) }}" id="act-form" data-form="{{ $formKey }}" data-pick-form class="mt-4">
                    @csrf
                    <p class="choice" data-choice data-filled="false" data-empty-text="{{ $emptyText }}">
                        <x-icon name="target" class="size-5" /><span data-choice-text>{{ $emptyText }}</span>
                    </p>
                    <button class="btn btn-primary btn-block mt-3" data-choice-submit>
                        {{ $prompt['submitted'] ? 'Modifier mon choix' : $prompt['button'] }}
                    </button>
                    {{-- Étape facultative (corbeau, loup blanc…) : on peut passer son tour. --}}
                    @if (! empty($prompt['optional']))
                        <button name="pass" value="1" formnovalidate class="btn mt-2 w-full">Ne rien faire</button>
                    @endif
                    <p class="mt-2 text-center text-xs text-label">Raccourcis : numéro de la maison au clavier, puis Entrée.</p>
                </form>
            @endif

            @if ($prompt['submitted'] ?? false)
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Choix enregistré. {{ $sleepAgain }}</p>
            @endif
            @if (! empty($prompt['result']))
                <p class="mt-3 flex items-start gap-2 rounded-[5px] border border-lamp/50 bg-lamp/10 px-3 py-2 text-sm font-semibold text-lamp"><x-icon name="eye" class="mt-px size-4" />{{ $prompt['result'] }}</p>
            @endif
        </section>
        @break

    @case('candidacy')
        <section class="panel panel-active">
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="trophy" class="size-6 text-lamp" />Élection du maire</h2>
            <p class="prompt-help">Veux-tu te présenter ? La voix du maire compte double au vote du village.</p>
            <p class="mt-3 text-sm text-label">Candidats : {{ implode(', ', $prompt['candidates']) ?: 'personne pour l\'instant' }}.</p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4">
                @csrf
                <button name="candidate" value="{{ $prompt['candidate'] ? '0' : '1' }}" @class(['btn btn-block', 'btn-primary' => ! $prompt['candidate']])>
                    {{ $prompt['candidate'] ? 'Retirer ma candidature' : 'Je me présente' }}
                </button>
            </form>
            @if ($prompt['candidate'])
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Tu es candidat.</p>
            @endif
        </section>
        @break

    @case('cards')
        <section class="panel panel-active">
            <h2 class="prompt-title flex items-center gap-2"><x-role-icon role="comedien" class="size-8" />{{ $prompt['title'] }}</h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4 grid grid-cols-3 gap-2">
                @csrf
                @foreach ($prompt['cards'] as $card)
                    <label class="block">
                        <input type="radio" name="card" value="{{ $card }}" class="peer sr-only" @checked($prompt['selected'] === $card)>
                        <span class="pick-card"><x-role-icon :role="$card" class="size-14" /><span class="font-display text-sm font-semibold uppercase">{{ $rolesConfig[$card]['label'] }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary btn-block col-span-3">{{ $prompt['submitted'] ? 'Modifier' : 'Jouer ce rôle' }}</button>
                <button name="pass" value="1" class="btn col-span-3">Ne rien faire</button>
            </form>
            @if ($prompt['submitted'])
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Choix enregistré. {{ $sleepAgain }}</p>
            @endif
        </section>
        @break

    @case('camp')
        <section class="panel panel-active">
            <h2 class="prompt-title">{{ $prompt['title'] }}</h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4 grid grid-cols-2 gap-3">
                @csrf
                @foreach (['village' => ['villageois', 'Le village'], 'loups' => ['loup_garou', 'Les loups-garous']] as $value => [$icon, $label])
                    <label class="block">
                        <input type="radio" name="camp" value="{{ $value }}" class="peer sr-only" @checked($prompt['selected'] === $value)>
                        <span class="pick-card"><x-role-icon :role="$icon" class="size-14" /><span class="font-display font-semibold uppercase">{{ $label }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary btn-block col-span-2">{{ $prompt['selected'] ? 'Modifier' : 'Valider' }}</button>
            </form>
            @if ($prompt['selected'])
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Choix enregistré.</p>
            @endif
        </section>
        @break

    @case('infect')
        <section class="panel panel-active">
            <h2 class="prompt-title">{{ $prompt['title'] }}</h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>
            <p class="mt-3 text-sm">Victime des loups : <strong>{{ $prompt['victim'] ?? 'personne' }}</strong></p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4 grid grid-cols-2 gap-3">
                @csrf
                @foreach (['1' => 'Infecter', '0' => 'Ne rien faire'] as $value => $label)
                    <label class="block">
                        <input type="radio" name="infect" value="{{ $value }}" class="peer sr-only" @checked($prompt['selected'] === (string) $value)>
                        <span class="pick-card">
                            @if ($value === '1')<x-role-icon role="infect_pere_des_loups" class="size-14" />@else<x-icon name="cross" class="size-14 p-3 text-label" />@endif
                            <span class="font-display font-semibold uppercase">{{ $label }}</span>
                        </span>
                    </label>
                @endforeach
                <button class="btn btn-primary btn-block col-span-2">{{ $prompt['selected'] !== null ? 'Modifier' : 'Valider' }}</button>
            </form>
            @if ($prompt['selected'] !== null)
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Choix enregistré.</p>
            @endif
        </section>
        @break

    @case('witch')
        <section class="panel panel-active">
            <h2 class="prompt-title">{{ $prompt['title'] }}</h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>

            <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4 space-y-5">
                @csrf
                <fieldset>
                    <legend class="label">Potion de vie {{ $prompt['potions']['life'] ? '' : '(déjà utilisée)' }}</legend>
                    @if ($prompt['victims']->isEmpty())
                        <p class="text-sm text-label">Personne n'est attaqué cette nuit.</p>
                    @else
                        <div class="space-y-2">
                            <label class="option">
                                <input type="radio" name="heal" value="" class="check" @checked(! $prompt['heal'])> <span class="text-sm">Ne sauver personne</span>
                            </label>
                            @foreach ($prompt['victims'] as $victim)
                                <label @class(['option', 'opacity-40' => ! $prompt['potions']['life']])>
                                    <input type="radio" name="heal" value="{{ $victim->id }}" class="check" @checked($prompt['heal'] === $victim->id) @disabled(! $prompt['potions']['life'])>
                                    <span class="text-sm">Sauver <strong>n°{{ $victim->number }} {{ $victim->display_name }}</strong> (attaqué cette nuit)</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </fieldset>

                <div>
                    <label for="poison" class="label">Potion de mort {{ $prompt['potions']['death'] ? '' : '(déjà utilisée)' }}</label>
                    <select id="poison" name="poison" class="input" @disabled(! $prompt['potions']['death'])>
                        <option value="">Empoisonner personne</option>
                        @foreach ($prompt['targets'] as $target)
                            <option value="{{ $target->id }}" @selected($prompt['poison'] === $target->id)>n°{{ $target->number }} {{ $target->display_name }}</option>
                        @endforeach
                    </select>
                </div>

                <button class="btn btn-primary btn-block">{{ $prompt['submitted'] ? 'Modifier mon choix' : 'Valider' }}</button>
            </form>
            @if ($prompt['submitted'])
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Choix enregistré. {{ $sleepAgain }}</p>
            @endif
        </section>
        @break

    @case('info')
        <section class="panel panel-active">
            <h2 class="prompt-title">{{ $prompt['title'] }}</h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>
            <ul class="mt-3 space-y-1 text-base font-semibold">
                @foreach ($prompt['lines'] as $line) <li class="flex items-center gap-2"><x-icon name="house" class="size-4 text-lamp" />{{ $line }}</li> @endforeach
            </ul>
        </section>
        @break

    @case('duel')
        <section class="panel panel-active">
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="scale" class="size-6 text-lamp" />{{ $prompt['title'] }}</h2>
            <p class="prompt-help">Manche {{ $prompt['round'] }}. {{ $prompt['help'] }}</p>
            <form method="POST" action="{{ route('games.play', $game) }}" data-form="{{ $formKey }}" class="mt-4 grid grid-cols-3 gap-2">
                @csrf
                @foreach (['pierre' => ['rock', 'Pierre'], 'feuille' => ['paper', 'Feuille'], 'ciseaux' => ['scissors', 'Ciseaux']] as $value => [$icon, $label])
                    <label class="block">
                        <input type="radio" name="rps" value="{{ $value }}" class="peer sr-only" @checked($prompt['selected'] === $value)>
                        <span class="pick-card"><x-icon :name="$icon" class="size-11" /><span class="font-display font-semibold uppercase">{{ $label }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary btn-block col-span-3">{{ $prompt['submitted'] ? 'Changer de signe' : 'Jouer' }}</button>
            </form>
            @if ($prompt['submitted'])
                <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ok"><x-icon name="check" class="size-4" />Signe enregistré. Résultat quand tout le monde a joué.</p>
            @endif
        </section>
        @break

    @case('dead')
        <section class="panel">
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="grave" class="size-6 text-label" />Tu as été éliminé</h2>
            @if ($player['ghost'] ?? false)
                <p class="prompt-help">Mode fantôme : tu peux maintenant voir tous les rôles et les secrets de la partie (sous la carte). Ne révèle rien aux vivants !</p>
            @else
                <p class="prompt-help">Tu ne joues plus, mais tu peux suivre la partie. Ne révèle rien aux autres joueurs !</p>
            @endif
        </section>
        @break

    @case('ended')
        <section class="panel">
            <h2 class="prompt-title flex items-center gap-2"><x-icon name="flag" class="size-6 text-lamp" />Partie terminée</h2>
            <p class="prompt-help">Tous les rôles sont révélés sur la carte, et le récap complet est sous la carte.</p>
        </section>
        @break

    @default
        {{-- sleep, woken, wait --}}
        <section class="panel">
            <h2 class="prompt-title flex items-center gap-2">
                <x-icon :name="$prompt['icon'] ?? ($prompt['type'] === 'sleep' ? 'moon' : 'hourglass')" class="size-6 text-label" />{{ $prompt['title'] }}
            </h2>
            <p class="prompt-help">{{ $prompt['help'] }}</p>
            @if (($player['fireflies'] ?? false) && ! $game->table_mode)
                <p class="mt-3 flex items-start gap-2 text-sm text-lamp-soft"><x-icon name="firefly" class="mt-px size-4" />Clique les lucioles qui apparaissent sur la carte.</p>
            @endif
        </section>
@endswitch
