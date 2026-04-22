<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class Householder extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = ['email', 'password', 'name', 'phone', 'status', 'smartlock_account'];

    protected $hidden = ['password'];

    protected $casts = [
        'created_at' => 'datetime:d-m-Y',
        'updated_at' => 'datetime:d-m-Y',
        'smartlock_account' => 'array',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];


    public function getAuthPassword()
    {
        return $this->password;
    }

    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = Hash::make($value);
    }

    public function getSmartLockAccount(?string $provider = null): ?array
    {
        $account = $this->smartlock_account;

        if (!is_array($account) || empty($account)) {
            return null;
        }

        if (isset($account['username'], $account['password'])) {
            if ($provider && isset($account['provider']) && $account['provider'] !== $provider) {
                return null;
            }

            return $account;
        }

        if ($provider && isset($account[$provider]) && is_array($account[$provider])) {
            return $account[$provider];
        }

        return null;
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function iotConnections(): HasMany
    {
        return $this->hasMany(IotConnection::class);
    }
}
