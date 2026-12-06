<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de développement uniquement (mot de passe : "password").
     * Pour créer un vrai admin : php artisan user:make-admin <pseudo>
     */
    public function run(): void
    {
        User::factory()->admin()->create(['pseudo' => 'admin']);
        User::factory(8)->create();
    }
}
