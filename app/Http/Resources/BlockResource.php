<?php

namespace App\Http\Resources;

use App\Models\Block;
use Illuminate\Http\Resources\Json\JsonResource;

class BlockResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'householder_id' => $this->householder_id,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'rooms' => RoomResource::collection($this->whenLoaded('rooms')),
            'devices' => DeviceResource::collection($this->whenLoaded('devices')),
            'created_at' => $this->formatCreatedAt(),
            'updated_at' => $this->formatUpdatedAt(),
        ];
    }
}
