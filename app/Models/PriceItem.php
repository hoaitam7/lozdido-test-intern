<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PriceItem extends Model
{
    protected $fillable = ['name', 'price'];

    protected $casts = [
        'price' => 'decimal:2',
    ];
    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'room_price_item');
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
