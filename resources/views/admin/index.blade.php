@extends('layouts.app')
@section('title', 'Administration')

@section('content')
<h1 class="page-title">Administration</h1>

<h2 class="mb-3 mt-8 font-display text-lg font-semibold text-lamp">Utilisateurs ({{ $users->count() }})</h2>
<div class="panel overflow-x-auto !p-0">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-contour text-xs uppercase tracking-wider text-label">
            <tr><th class="px-4 py-3">Joueur</th><th class="px-4 py-3">Rôle</th><th class="px-4 py-3">Parties créées</th><th class="px-4 py-3 text-right">Actions</th></tr>
        </thead>
        <tbody class="divide-y divide-contour">
            @foreach ($users as $u)
                <tr>
                    <td class="px-4 py-3">
                        <span class="flex items-center gap-2">
                            <img src="{{ $u->avatar_url }}" alt="" class="h-8 w-8 rounded-full object-cover">
                            <span class="font-semibold">{{ $u->pseudo }}</span>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="badge {{ $u->isAdmin() ? 'border-lamp/60 text-lamp' : '' }}">{{ $u->role }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $u->created_games_count }}</td>
                    <td class="px-4 py-3">
                        @unless ($u->is(auth()->user()))
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.users.role', $u) }}">@csrf
                                    <button class="btn !py-1">{{ $u->isAdmin() ? 'Retirer admin' : 'Passer admin' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                                      onsubmit="return confirm('Supprimer le compte de {{ e($u->pseudo) }} ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger !py-1">Supprimer</button>
                                </form>
                            </div>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h2 class="mb-3 mt-10 font-display text-lg font-semibold text-lamp">Parties ({{ $games->count() }})</h2>
<div class="panel overflow-x-auto !p-0">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-contour text-xs uppercase tracking-wider text-label">
            <tr><th class="px-4 py-3">Nom</th><th class="px-4 py-3">Maître du jeu</th><th class="px-4 py-3">Joueurs</th><th class="px-4 py-3">État</th><th class="px-4 py-3 text-right">Actions</th></tr>
        </thead>
        <tbody class="divide-y divide-contour">
            @forelse ($games as $g)
                <tr>
                    <td class="px-4 py-3 font-semibold"><a href="{{ route('games.show', $g) }}" class="hover:text-lamp">{{ $g->name }}</a></td>
                    <td class="px-4 py-3">{{ $g->auto_master ? 'Automatique' : $g->master->pseudo }}</td>
                    <td class="px-4 py-3">{{ $g->players_count }}/{{ $g->max_players }}</td>
                    <td class="px-4 py-3"><span class="badge">{{ $g->isEnded() ? 'Terminée' : ($g->isStarted() ? 'En cours' : 'En attente') }}</span></td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('games.destroy', $g) }}" class="flex justify-end"
                              onsubmit="return confirm('Supprimer cette partie ?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger !py-1">Supprimer</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-label">Aucune partie.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
