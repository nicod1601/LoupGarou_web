<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlayer extends Model
{
    protected $fillable = ['game_id', 'user_id', 'number', 'role', 'is_alive'];

    protected function casts(): array
    {
        return ['is_alive' => 'boolean'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
