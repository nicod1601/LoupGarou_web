<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Loup-Garou') · Loup-Garou</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @if (View::hasSection('autorefresh')) data-autorefresh="1" @endif>
    <header class="border-b border-line/70 bg-night/70 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('games.index') }}" class="font-display text-xl font-bold tracking-wide text-moon">
                🐺 <span class="text-gold">Loup-Garou</span>
            </a>

            @auth
                <nav class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('games.index') }}" class="btn hidden sm:inline-flex">Parties</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.index') }}" class="btn">Admin</a>
                    @endif
                    <div class="flex items-center gap-2 pl-1">
                        <img src="{{ auth()->user()->avatar_url }}" alt="" class="h-8 w-8 rounded-full border border-line object-cover">
                        <span class="hidden text-sm font-semibold sm:inline">{{ auth()->user()->pseudo }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn" type="submit">Déconnexion</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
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
