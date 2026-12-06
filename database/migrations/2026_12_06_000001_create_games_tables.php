<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Le créateur de la partie.
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            // Le maître du jeu : ne joue pas, n'apparaît pas dans la grille.
            $table->foreignId('master_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('max_players');
            $table->string('status')->default('waiting'); // waiting | started
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });

        // Composition de la partie : combien de cartes de chaque rôle.
        Schema::create('game_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->unsignedSmallInteger('count');
            $table->unique(['game_id', 'role']);
        });

        Schema::create('game_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('role')->nullable(); // attribué au lancement
            $table->boolean('is_alive')->default(true);
            $table->timestamps();
            $table->unique(['game_id', 'user_id']);
            $table->unique(['game_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_players');
        Schema::dropIfExists('game_roles');
        Schema::dropIfExists('games');
    }
};
