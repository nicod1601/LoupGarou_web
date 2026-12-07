<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0c0a14">
    <title>@yield('title', 'Loup-Garou') · Loup-Garou</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="sticky top-0 z-30 border-b border-line/70 bg-night/80 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
            <a href="{{ route('games.index') }}" class="flex min-w-0 items-center gap-2.5 font-display text-lg font-bold tracking-wide text-moon sm:text-xl">
                <img src="{{ asset('images/logo.svg') }}" alt="" class="size-8 shrink-0 sm:size-9">
                <span class="truncate text-gold">Loup-Garou</span>
            </a>

            @auth
                <nav class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <a href="{{ route('games.index') }}" class="btn hidden sm:inline-flex">Parties</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.index') }}" class="btn btn-sm sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">Admin</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" title="Mon profil" aria-label="Mon profil"
                       @class(['flex min-h-11 items-center gap-2 rounded-full border border-transparent py-1 pl-1 pr-1 transition hover:border-line md:pr-3 sm:min-h-10', 'border-gold/60 bg-panel' => request()->routeIs('profile.*')])>
                        <img src="{{ auth()->user()->avatar_url }}" alt="" class="size-8 rounded-full border border-line object-cover">
                        <span class="hidden max-w-32 truncate text-sm font-semibold md:inline">{{ auth()->user()->pseudo }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm" type="submit">Déconnexion</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                {{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg border border-blood/60 bg-blood/15 px-4 py-3 text-sm text-red-200">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
