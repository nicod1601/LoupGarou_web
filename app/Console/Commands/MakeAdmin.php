<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:make-admin {pseudo : Le pseudo du compte à promouvoir}')]
#[Description('Donne le rôle admin à un utilisateur existant')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $user = User::where('pseudo', $this->argument('pseudo'))->first();

        if (! $user) {
            $this->error('Aucun utilisateur avec ce pseudo.');

            return self::FAILURE;
        }

        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->info("{$user->pseudo} est maintenant admin.");

        return self::SUCCESS;
    }
}
