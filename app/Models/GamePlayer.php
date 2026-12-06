<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlayer extends Model
{
    protected $fillable = ['game_id', 'user_id', 'number', 'role', 'is_alive'];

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

    public function getRoleLabelAttribute(): ?string
    {
        return $this->role ? config("loupgarou.roles.{$this->role}.label", $this->role) : null;
    }

    public function getRoleIconAttribute(): ?string
    {
        return $this->role ? config("loupgarou.roles.{$this->role}.icon", '❔') : null;
    }
}
