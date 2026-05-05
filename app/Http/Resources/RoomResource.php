<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'block_id' => $this->block_id,
            'block_name' => $this->block ? $this->block->name : null,
            'householder_id' => $this->householder_id,
            'room_number' => $this->room_number,
            'floor' => $this->floor,
            'area' => $this->area !== null ? (float) $this->area : null,
            'area_formatted' => $this->formatArea(),
            'price' => $this->price !== null ? (float) $this->price : null,
            'price_formatted' => $this->formatPrice(),
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'limit' => $this->limit,
            'customers' => CustomerResource::collection($this->whenLoaded('customers')),
            'devices' => DeviceResource::collection($this->whenLoaded('devices')),
            'created_at' => $this->formatCreatedAt(),
            'updated_at' => $this->formatUpdatedAt(),
        ];
    }
}
