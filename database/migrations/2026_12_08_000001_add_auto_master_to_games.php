<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // Maître du jeu automatique : le site enchaîne les étapes, il n'y a plus de maître humain.
            $table->boolean('auto_master')->default(false)->after('ghost_mode');
            $table->foreignId('master_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('auto_master');
            $table->foreignId('master_id')->nullable(false)->change();
        });
    }
};
