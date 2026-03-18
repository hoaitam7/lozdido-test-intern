<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    protected $fillable = ['room_id', 'name', 'phone'];

    // 1 customer belongs to 1 room
    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
