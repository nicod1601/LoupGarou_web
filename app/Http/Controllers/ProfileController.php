<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\AvatarOptimizer;
use App\Services\PlayerStats;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit(Request $request, PlayerStats $stats): View
    {
        return view('profile.edit', [
            'user' => $request->user()->loadCount(['games', 'masteredGames']),
            'stats' => $stats->forUser($request->user()),
        ]);
    }

    public function update(UpdateProfileRequest $request, AvatarOptimizer $avatars): RedirectResponse
    {
        $user = $request->user();
        $user->pseudo = $request->string('pseudo')->trim()->toString();

        if ($request->hasFile('avatar')) {
            $previous = $user->avatar;
            // Le nom du fichier est généré par Laravel : on ne garde jamais celui de l'utilisateur.
            $user->avatar = $avatars->store($request->file('avatar'), 'avatars');

            if ($previous && str_starts_with($previous, 'avatars/')) {
                Storage::disk('public')->delete($previous);
            }
        }

        $user->save();

        return redirect()->route('profile.edit')->with('status', 'Profil mis à jour.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->string('password')->toString()]);

        return redirect()->route('profile.edit')->with('status', 'Mot de passe modifié.');
    }
}
