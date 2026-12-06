<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // intro | night | day | vote | tie | hunter | dusk | ended
            $table->string('phase')->nullable()->after('status');
            // Numéro de la nuit en cours (la nuit 1 et le jour qui suit partagent le même numéro).
            $table->unsignedSmallInteger('day_number')->default(0)->after('phase');
            // Mémoire du moteur : étape en cours, potions de la sorcière, amoureux, etc.
            $table->json('state')->nullable()->after('day_number');
            $table->string('winner')->nullable()->after('state');
        });

        Schema::table('game_players', function (Blueprint $table) {
            // Marques posées pendant la partie : loup infecté, envoûté, sans droit de vote…
            $table->json('flags')->nullable()->after('is_alive');
        });

        // Les choix faits par les joueurs (une ligne par joueur, nuit et étape).
        Schema::create('game_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_player_id')->constrained('game_players')->cascadeOnDelete();
            $table->unsignedSmallInteger('night');
            $table->string('step');
            $table->foreignId('target_id')->nullable()->constrained('game_players')->cascadeOnDelete();
            $table->foreignId('target2_id')->nullable()->constrained('game_players')->cascadeOnDelete();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->unique(['game_id', 'game_player_id', 'night', 'step']);
        });

        // Journal de la partie : public (annonces du village), maître (secrets), joueur (privé).
        Schema::create('game_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number')->default(0);
            $table->string('visibility')->default('public'); // public | master | player
            $table->foreignId('game_player_id')->nullable()->constrained('game_players')->cascadeOnDelete();
            $table->text('message');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['game_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_events');
        Schema::dropIfExists('game_actions');

        Schema::table('game_players', fn (Blueprint $table) => $table->dropColumn('flags'));
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['phase', 'day_number', 'state', 'winner']));
    }
};
