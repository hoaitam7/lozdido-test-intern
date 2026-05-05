<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'householder_id' => $this->householder_id,
            'block_id' => $this->block_id,
            'room_id' => $this->room_id,
            'device_name' => $this->device_name,
            'provider' => $this->provider,
            'lockId' => $this->lockId,
            'status' => $this->status,
            'created_at' => $this->created_at ? $this->created_at->format('d/m/Y H:i:s') : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('d/m/Y H:i:s') : null,
        ];
    }
}
