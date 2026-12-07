<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // Mode Table : tout le monde dans la même pièce, sur son téléphone, avec un maître humain qui parle à voix haute.
            $table->boolean('table_mode')->default(false)->after('auto_master');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('table_mode');
        });
    }
};
