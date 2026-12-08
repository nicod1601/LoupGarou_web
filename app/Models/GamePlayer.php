<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GamePlayer extends Model
{
    protected $fillable = ['game_id', 'user_id', 'number', 'pseudo', 'avatar', 'role', 'is_alive'];

    protected function casts(): array
    {
        return ['is_alive' => 'boolean', 'flags' => 'array'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function flag(string $key, mixed $default = null): mixed
    {
        return ($this->flags ?? [])[$key] ?? $default;
    }

    public function setFlag(string $key, mixed $value): void
    {
        $this->flags = array_merge($this->flags ?? [], [$key => $value]);
    }

    /** Nom affiché dans cette partie : celui donné par le maître du jeu, sinon le pseudo du compte. */
    public function getDisplayNameAttribute(): string
    {
        return $this->pseudo ?? $this->user->pseudo;
    }

    /** Photo affichée dans cette partie : celle donnée par le maître du jeu, sinon celle du compte. */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            return asset('storage/'.$this->avatar);
        }

        return $this->user->avatar_url;
    }

    /** Supprime une photo de partie que plus aucun joueur n'utilise (une relance la partage). */
    public static function deleteUnusedAvatar(?string $path): void
    {
        if ($path && ! static::where('avatar', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    public function getRoleLabelAttribute(): ?string
    {
        return $this->role ? config("loupgarou.roles.{$this->role}.label", $this->role) : null;
    }
}
