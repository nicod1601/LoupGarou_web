<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

// `role` n'est volontairement pas dans $fillable : impossible de se
// promouvoir admin via un formulaire.
#[Fillable(['pseudo', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const ROLE_PLAYER = 'joueur';
    public const ROLE_ADMIN = 'admin';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function getAvatarUrlAttribute(): string
    {
        // Repli sur une image par défaut si le fichier a disparu (ex. données de dev).
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            return Storage::disk('public')->url($this->avatar);
        }

        return asset('images/default-avatar.svg');
    }

    public function createdGames(): HasMany
    {
        return $this->hasMany(Game::class, 'creator_id');
    }

    public function masteredGames(): HasMany
    {
        return $this->hasMany(Game::class, 'master_id');
    }

    public function games(): BelongsToMany
    {
        return $this->belongsToMany(Game::class, 'game_players')->withPivot('number', 'role');
    }
}
