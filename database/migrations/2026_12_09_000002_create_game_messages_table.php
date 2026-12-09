<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            // Vide quand c'est le maître du jeu qui écrit.
            $table->foreignId('game_player_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('channel', 16);
            $table->string('body', 500);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['game_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_messages');
    }
};
