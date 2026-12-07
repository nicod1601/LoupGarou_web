<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="@yield('theme-color', '#0b1524')">
    <title>@yield('title', 'Loup-Garou') · Loup-Garou</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="sticky top-0 z-40 border-b border-contour bg-ink/90 backdrop-blur-sm">
        <div @class(['mx-auto flex items-center justify-between gap-3 px-4 py-2 sm:px-6', 'max-w-[110rem]' => View::hasSection('wide'), 'max-w-6xl' => ! View::hasSection('wide')])>
            <a href="{{ route('games.index') }}" class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/logo.svg') }}" alt="" class="size-9 shrink-0">
                <span class="font-display truncate text-xl font-bold uppercase tracking-[0.12em] text-paper">Loup-Garou</span>
            </a>

            @auth
                <nav class="flex shrink-0 items-center gap-1 sm:gap-2" aria-label="Navigation principale">
                    <a href="{{ route('games.index') }}" @class(['btn btn-ghost hidden sm:inline-flex', '!text-lamp' => request()->routeIs('games.index')])>Parties</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.index') }}" @class(['btn btn-ghost', '!text-lamp' => request()->routeIs('admin.*')])>Admin</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" title="Mon profil" aria-label="Mon profil"
                       @class(['flex min-h-11 items-center gap-2 rounded-full border py-1 pl-1 pr-1 transition hover:border-contour md:pr-3 sm:min-h-10', 'border-lamp/60 bg-sheet' => request()->routeIs('profile.*'), 'border-transparent' => ! request()->routeIs('profile.*')])>
                        <img src="{{ auth()->user()->avatar_url }}" alt="" class="size-8 rounded-full border border-contour object-cover">
                        <span class="font-display hidden max-w-32 truncate text-[0.95rem] font-semibold md:inline">{{ auth()->user()->pseudo }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost" type="submit" title="Déconnexion" aria-label="Déconnexion">
                            <x-icon name="logout" /><span class="hidden lg:inline">Déconnexion</span>
                        </button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>

    <main @class(['mx-auto px-4 py-6 sm:px-6', 'max-w-[110rem] sm:py-6' => View::hasSection('wide'), 'max-w-6xl sm:py-10' => ! View::hasSection('wide')])>
        @if (session('status'))
            <div class="flash flash-ok" role="status"><x-icon name="check" class="text-ok" />{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="flash flash-error" role="alert"><x-icon name="warning" class="text-mark" />{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
