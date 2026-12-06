<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameEvent extends Model
{
    public const UPDATED_AT = null;

    public const PUBLIC = 'public';

    public const MASTER = 'master';

    public const PLAYER = 'player';

    protected $fillable = ['game_id', 'day_number', 'visibility', 'game_player_id', 'message'];
}
