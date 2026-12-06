<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameRole extends Model
{
    public $timestamps = false;

    protected $fillable = ['game_id', 'role', 'count'];

    public function getLabelAttribute(): string
    {
        return config("loupgarou.roles.{$this->role}.label", $this->role);
    }

    public function getIconAttribute(): string
    {
        return config("loupgarou.roles.{$this->role}.icon", '❔');
    }
}
