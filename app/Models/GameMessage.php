<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['game_id', 'game_player_id', 'channel', 'body'];
}
