<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\AvatarOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $key = Str::lower($request->string('pseudo')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'pseudo' => "Trop de tentatives. Réessaie dans {$seconds} secondes.",
            ]);
        }

        if (! Auth::attempt($request->only('pseudo', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'pseudo' => 'Pseudo ou mot de passe incorrect.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('games.index'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, AvatarOptimizer $avatars): RedirectResponse
    {
        $user = new User([
            'pseudo' => $request->string('pseudo')->trim()->toString(),
            'password' => $request->string('password')->toString(),
            // Le nom du fichier est généré par Laravel : on ne garde jamais celui de l'utilisateur.
            'avatar' => $avatars->store($request->file('avatar'), 'avatars'),
        ]);
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('games.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
