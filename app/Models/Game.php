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

    protected $fillable = ['name', 'creator_id', 'master_id', 'max_players', 'ghost_mode', 'auto_master', 'table_mode', 'reveal_dead_roles', 'comedian_cards'];

    // Une partie fraîchement créée est « en attente » même avant d'être relue en base.
    protected $attributes = ['status' => self::WAITING, 'day_number' => 0, 'ghost_mode' => false, 'auto_master' => false, 'table_mode' => false, 'reveal_dead_roles' => false];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'state' => 'array', 'ghost_mode' => 'boolean', 'auto_master' => 'boolean', 'table_mode' => 'boolean', 'reveal_dead_roles' => 'boolean', 'comedian_cards' => 'array'];
    }

    /**
     * L'hôte lance, relance et peut arrêter la partie : le maître du jeu, ou le créateur
     * quand le maître est automatique (il ne voit aucun secret pour autant).
     */
    public function isHost(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->auto_master ? $user->id === $this->creator_id : $user->id === $this->master_id;
    }

    /** La partie relancée à la suite de celle-ci (mêmes joueurs, même composition). */
    public function nextGame(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'next_game_id');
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

    public function messages(): HasMany
    {
        return $this->hasMany(GameMessage::class);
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
