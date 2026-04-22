<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    use HasFactory;

    public const PROVIDER_TUYA = 'tuya';
    public const PROVIDER_TTLOCK = 'ttlock';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';
    public const STATUS_DELETED = 'deleted';

    protected $fillable = [
        'householder_id',
        'block_id',
        'room_id',
        'device_name',
        'provider',
        'lockId',
        'status',
    ];

    public function householder(): BelongsTo
    {
        return $this->belongsTo(Householder::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
