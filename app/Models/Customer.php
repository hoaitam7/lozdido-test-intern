<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    // use SoftDeletes;

    // protected $table = 'customers';

    // protected $fillable = ['householder_id', 'contract_id', 'room_id', 'full_name', 'phone', 'email', 'id_card', 'address', 'notes'];

    // public function room()
    // {
    //     return $this->belongsTo(Room::class);
    // }
}
