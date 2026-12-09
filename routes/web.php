<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameChatController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameFlowController;
use App\Http\Controllers\GameSetupController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/parties');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login']);
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('profile.password');

    Route::get('/parties', [GameController::class, 'index'])->name('games.index');
    Route::get('/parties/nouvelle', [GameController::class, 'create'])->name('games.create');
    Route::post('/parties', [GameController::class, 'store'])->name('games.store');
    Route::get('/parties/{game}', [GameController::class, 'show'])->name('games.show');
    Route::post('/parties/{game}/rejoindre', [GameController::class, 'join'])->name('games.join');
    Route::post('/parties/{game}/quitter', [GameController::class, 'leave'])->name('games.leave');
    Route::post('/parties/{game}/lancer', [GameController::class, 'start'])->name('games.start');
    Route::post('/parties/{game}/relancer', [GameController::class, 'relaunch'])->name('games.relaunch');
    Route::delete('/parties/{game}', [GameController::class, 'destroy'])->name('games.destroy');

    // Réglages du maître du jeu.
    Route::get('/parties/{game}/composition', [GameSetupController::class, 'editComposition'])->name('games.composition.edit');
    Route::put('/parties/{game}/composition', [GameSetupController::class, 'updateComposition'])->name('games.composition.update');
    Route::get('/parties/{game}/joueurs', [GameSetupController::class, 'editPlayers'])->name('games.players.edit');
    Route::put('/parties/{game}/joueurs/{player}', [GameSetupController::class, 'updatePlayer'])
        ->scopeBindings()->name('games.players.update');

    // Déroulement de la partie.
    Route::get('/parties/{game}/etat', [GameFlowController::class, 'state'])->name('games.state');
    // Tchat de la partie (lecture régulière et envoi, limités pour éviter le spam).
    Route::get('/parties/{game}/tchat', [GameChatController::class, 'index'])->middleware('throttle:150,1')->name('games.chat');
    Route::post('/parties/{game}/tchat', [GameChatController::class, 'store'])->middleware('throttle:20,1')->name('games.chat.store');
    Route::post('/parties/{game}/jouer', [GameFlowController::class, 'play'])->name('games.play');

    Route::prefix('/parties/{game}/maitre')->name('games.master.')->group(function () {
        Route::post('/nuit', [GameFlowController::class, 'night'])->name('night');
        Route::post('/etape', [GameFlowController::class, 'next'])->name('next');
        Route::post('/victime', [GameFlowController::class, 'forceVictim'])->name('victim');
        Route::post('/election', [GameFlowController::class, 'openElection'])->name('election');
        Route::post('/election/vote', [GameFlowController::class, 'openMayorVote'])->name('election.vote');
        Route::post('/maire', [GameFlowController::class, 'closeMayorVote'])->name('mayor');
        Route::post('/vote', [GameFlowController::class, 'openVote'])->name('vote');
        Route::post('/cloturer', [GameFlowController::class, 'closeVote'])->name('close');
        Route::post('/egalite', [GameFlowController::class, 'resolveTie'])->name('tie');
        Route::post('/chasseur', [GameFlowController::class, 'skipHunter'])->name('hunter');
        Route::post('/eliminer', [GameFlowController::class, 'eliminate'])->name('eliminate');
        Route::post('/ressusciter', [GameFlowController::class, 'revive'])->name('revive');
        Route::post('/minuteur', [GameFlowController::class, 'timer'])->name('timer');
        Route::post('/touche', [GameFlowController::class, 'touched'])->name('touched');
        Route::post('/terminer', [GameFlowController::class, 'end'])->name('end');
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');
        Route::post('/utilisateurs/{user}/role', [AdminController::class, 'toggleRole'])->name('admin.users.role');
        Route::delete('/utilisateurs/{user}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
    });
});
