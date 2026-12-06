<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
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

    Route::get('/parties', [GameController::class, 'index'])->name('games.index');
    Route::get('/parties/nouvelle', [GameController::class, 'create'])->name('games.create');
    Route::post('/parties', [GameController::class, 'store'])->name('games.store');
    Route::get('/parties/{game}', [GameController::class, 'show'])->name('games.show');
    Route::post('/parties/{game}/rejoindre', [GameController::class, 'join'])->name('games.join');
    Route::post('/parties/{game}/quitter', [GameController::class, 'leave'])->name('games.leave');
    Route::post('/parties/{game}/lancer', [GameController::class, 'start'])->name('games.start');
    Route::delete('/parties/{game}', [GameController::class, 'destroy'])->name('games.destroy');

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');
        Route::post('/utilisateurs/{user}/role', [AdminController::class, 'toggleRole'])->name('admin.users.role');
        Route::delete('/utilisateurs/{user}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
    });
});
