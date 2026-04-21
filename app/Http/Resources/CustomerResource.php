<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'contract_id' => $this->contract_id,
            'room_number' => $this->room ? $this->room->room_number : null,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'id_card' => $this->id_card,
            'address' => $this->address,
            'notes' => $this->notes,
            'status' => $this->status,
            'created_at' => $this->formatCreatedAt(),
            'updated_at' => $this->formatUpdatedAt(),
        ];
    }
}
