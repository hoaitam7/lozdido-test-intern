<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Room extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_DELETED = 'deleted';

    protected $fillable = ['name', 'price', 'status'];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    protected $attributes = [
        'status' => self::STATUS_AVAILABLE,
    ];

    // 1 room has many customers
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    // 1 room has many price items
    public function priceItems()
    {
        return $this->belongsToMany(PriceItem::class, 'room_price_item');
    }
    public function formatPrice()
    {
        return number_format($this->price, 2) . ' VND';
    }
    public function fortmatDate()
    {
        return $this->created_at->format('d-m-Y');
    }
}
