<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IotConnection extends Model
{
    use HasFactory;

    protected $fillable = [
        'householder_id',
        'provider',
        'access_token',
        'refresh_token',
        'expires_at',
        'provider_data',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'provider_data' => 'array',
    ];

    public function householder(): BelongsTo
    {
        return $this->belongsTo(Householder::class);
    }
}
