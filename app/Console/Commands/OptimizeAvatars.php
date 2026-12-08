<?php

namespace App\Console\Commands;

use App\Models\GamePlayer;
use App\Models\User;
use App\Services\AvatarOptimizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('avatars:optimize')]
#[Description('Réduit les photos de profil déjà enregistrées (peut être relancée sans risque)')]
class OptimizeAvatars extends Command
{
    public function handle(AvatarOptimizer $optimizer): int
    {
        // Une même photo de partie est partagée entre une partie et sa relance.
        $paths = User::whereNotNull('avatar')->pluck('avatar')
            ->merge(GamePlayer::whereNotNull('avatar')->pluck('avatar'))
            ->unique();
        $converted = 0;

        foreach ($paths as $path) {
            $new = $optimizer->optimize($path);
            if ($new === null) {
                continue;
            }

            User::where('avatar', $path)->update(['avatar' => $new]);
            GamePlayer::where('avatar', $path)->update(['avatar' => $new]);
            Storage::disk('public')->delete($path);
            $converted++;
        }

        $this->info("$converted photo(s) réduite(s).");

        return self::SUCCESS;
    }
}
