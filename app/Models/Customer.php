<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_DELETED = 'deleted';

    protected $fillable = [
        'room_id',
        'contract_id',
        'name',
        'phone',
        'email',
        'id_card',
        'address',
        'notes',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }


    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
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
