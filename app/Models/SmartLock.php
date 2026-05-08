<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmartLock extends Model
{
    public const UNLOCK_TYPE_CARD = 'card';
    public const UNLOCK_TYPE_EKEY = 'ekey';
    public const UNLOCK_TYPE_PASSCODE = 'password';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_FROZEN = 'frozen';

    protected $fillable = [
        'device_id',
        'customer_id',
        'unlock_type',
        'key_id',
        'credential_number',
        'granted_at',
        'revoked_at',
        'status',
    ];

    protected $casts = [
        'granted_at' => 'datetime:d/m/Y H:i:s',
        'revoked_at' => 'datetime:d/m/Y H:i:s',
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
