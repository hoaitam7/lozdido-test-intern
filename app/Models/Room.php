<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Room extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'price', 'status'];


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
}
