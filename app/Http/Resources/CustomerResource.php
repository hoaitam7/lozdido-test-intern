<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // return [
        //     'id'      => $this->id,
        //     'name'    => $this->name,
        //     'phone'   => $this->phone,
        //     'room_id' => $this->room_id,
        //     'room_name'    => $this->room ? $this->room->name : null,
        //     'created_at' => $this->fortmatDate(),
        // ];
    }
}
