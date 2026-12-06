<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    public const WAITING = 'waiting';
    public const STARTED = 'started';

    protected $fillable = ['name', 'creator_id', 'master_id', 'max_players'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function master(): BelongsTo
    {
        return $this->belongsTo(User::class, 'master_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(GameRole::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class)->orderBy('number');
    }

    public function isWaiting(): bool
    {
        return $this->status === self::WAITING;
    }

    public function isStarted(): bool
    {
        return $this->status === self::STARTED;
    }

    public function isFull(): bool
    {
        return $this->players()->count() >= $this->max_players;
    }

    public function isMaster(?User $user): bool
    {
        return $user !== null && $user->id === $this->master_id;
    }

    public function hasPlayer(?User $user): bool
    {
        return $user !== null && $this->players()->where('user_id', $user->id)->exists();
    }
}
