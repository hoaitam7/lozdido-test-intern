<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmartLock extends Model
{
    public const UNLOCK_TYPE_EKEY = 'ekey';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_FROZEN = 'frozen';

    protected $fillable = [
        'device_id',
        'customer_id',
        'unlock_type',
        'key_id',
        'granted_at',
        'revoked_at',
        'status',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
