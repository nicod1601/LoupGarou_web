<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', [
            'users' => User::withCount(['createdGames', 'games'])->orderBy('pseudo')->get(),
            'games' => Game::with(['creator', 'master'])->withCount('players')->latest()->get(),
        ]);
    }

    public function toggleRole(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Tu ne peux pas changer ton propre rôle.');
        }

        $user->role = $user->isAdmin() ? User::ROLE_PLAYER : User::ROLE_ADMIN;
        $user->save();

        return back()->with('status', "{$user->pseudo} est maintenant {$user->role}.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Tu ne peux pas supprimer ton propre compte.');
        }

        $user->delete();

        return back()->with('status', "Compte {$user->pseudo} supprimé.");
    }
}
