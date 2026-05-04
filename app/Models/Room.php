<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_DELETED = 'deleted';

    protected $fillable = [
        'block_id',
        'householder_id',
        'room_number',
        'floor',
        'area',
        'price',
        'status',
        'limit',
    ];

    protected $casts = [
        'area' => 'decimal:2',
        'price' => 'decimal:0',
    ];

    protected $attributes = [
        'status' => self::STATUS_AVAILABLE,
    ];

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function householder(): BelongsTo
    {
        return $this->belongsTo(Householder::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function formatCreatedAt()
    {
        return $this->created_at ? $this->created_at->format('d-m-Y H:i:s') : null;
    }

    public function formatUpdatedAt()
    {
        return $this->updated_at ? $this->updated_at->format('d-m-Y H:i:s') : null;
    }

    public function formatArea()
    {
        return $this->area !== null ? number_format((float) $this->area, 2, '.', '') : null;
    }

    public function formatPrice()
    {
        return $this->price !== null ? number_format((float) $this->price, 0, '.', '.') : null;
    }

    public function getStatusLabel()
    {
        $statusLabels = [
            self::STATUS_AVAILABLE => 'Còn trống',
            self::STATUS_MAINTENANCE => 'Bảo trì',
            self::STATUS_OCCUPIED => 'Đã cho thuê',
            self::STATUS_DELETED => 'Đã xóa',
        ];

        return $statusLabels[$this->status] ?? 'Không xác định';
    }
}
