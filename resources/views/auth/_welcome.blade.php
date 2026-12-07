{{-- Présentation du jeu à côté des formulaires de connexion et d'inscription (grand écran). --}}
<section class="hidden lg:block">
    <img src="{{ asset('images/logo.svg') }}" alt="" class="size-20">
    <p class="mt-5 font-display text-6xl font-bold uppercase leading-none tracking-[0.04em] text-paper">Loup-Garou</p>
    <p class="mt-4 max-w-md text-lg leading-relaxed text-label">Le village se joue sur la carte, d'une salle à l'autre. Pas de narrateur à écouter : le site mène la partie.</p>

    <ol class="mt-10 max-w-md space-y-5">
        @foreach ([
            ['house', 'Une maison par joueur', 'Ta maison reste allumée tant que tu es en vie.'],
            ['moon', 'La nuit, chacun son tour', 'Les rôles se réveillent un par un, en secret.'],
            ['ballot', 'Le jour, on désigne', 'Clique la maison d\'un suspect, puis valide ton vote.'],
        ] as [$icon, $title, $text])
            <li class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full border border-lamp/60 text-lamp"><x-icon :name="$icon" class="size-5" /></span>
                <span>
                    <span class="block font-display text-lg font-semibold uppercase tracking-[0.03em]">{{ $title }}</span>
                    <span class="block text-sm text-label">{{ $text }}</span>
                </span>
            </li>
        @endforeach
    </ol>
</section>
