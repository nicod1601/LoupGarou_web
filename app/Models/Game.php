<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    public const WAITING = 'waiting';

    public const STARTED = 'started';

    public const ENDED = 'ended';

    protected $fillable = ['name', 'creator_id', 'master_id', 'max_players'];

    // Une partie fraîchement créée est « en attente » même avant d'être relue en base.
    protected $attributes = ['status' => self::WAITING, 'day_number' => 0];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'state' => 'array'];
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

    /** Partie lancée, qu'elle soit en cours ou terminée (les rôles sont distribués). */
    public function isStarted(): bool
    {
        return in_array($this->status, [self::STARTED, self::ENDED], true);
    }

    public function isOngoing(): bool
    {
        return $this->status === self::STARTED;
    }

    public function isEnded(): bool
    {
        return $this->status === self::ENDED;
    }

    public function actions(): HasMany
    {
        return $this->hasMany(GameAction::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class);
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
