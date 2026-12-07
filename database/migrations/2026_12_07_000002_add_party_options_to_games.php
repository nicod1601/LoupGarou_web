<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // Mode fantôme : les joueurs éliminés voient tous les rôles et les secrets du maître.
            $table->boolean('ghost_mode')->default(false)->after('max_players');
            // Partie relancée avec les mêmes joueurs : les écrans de l'ancienne partie y renvoient.
            $table->foreignId('next_game_id')->nullable()->after('winner')->constrained('games')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('next_game_id');
            $table->dropColumn('ghost_mode');
        });
    }
};
