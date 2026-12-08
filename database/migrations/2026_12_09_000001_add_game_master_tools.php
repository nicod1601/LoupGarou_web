<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // Faux par défaut : le rôle d'un mort reste caché jusqu'à la fin de la partie.
            $table->boolean('reveal_dead_roles')->default(false)->after('table_mode');
            // Cartes choisies par le maître du jeu pour le comédien (tirées au sort si vide).
            $table->json('comedian_cards')->nullable()->after('reveal_dead_roles');
        });

        Schema::table('game_players', function (Blueprint $table) {
            // Pseudo et photo choisis par le maître du jeu pour cette partie (le compte ne change pas).
            $table->string('pseudo')->nullable()->after('number');
            $table->string('avatar')->nullable()->after('pseudo');
        });
    }

    public function down(): void
    {
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['reveal_dead_roles', 'comedian_cards']));
        Schema::table('game_players', fn (Blueprint $table) => $table->dropColumn(['pseudo', 'avatar']));
    }
};
