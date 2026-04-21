<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'room_id',
        'householder_id',
        'customer_id',
        'start_date',
        'end_date',
        'deposit',
        'price',
        'monthly_rent',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date:d-m-Y',
        'end_date' => 'date:d-m-Y',
        'deposit' => 'decimal:0',
        'price' => 'decimal:0',
        'monthly_rent' => 'decimal:0',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];


    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }


    public function householder(): BelongsTo
    {
        return $this->belongsTo(Householder::class);
    }

    public function primaryCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }


    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }


    public function formatCreatedAt()
    {
        return $this->created_at ? $this->created_at->format('d-m-Y H:i:s') : null;
    }

    public function formatUpdatedAt()
    {
        return $this->updated_at ? $this->updated_at->format('d-m-Y H:i:s') : null;
    }
}
