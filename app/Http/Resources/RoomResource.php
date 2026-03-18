<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id'     => $this->id,
            'name'   => $this->name,
            'price'  => (float) $this->price,
            'status' => $this->status,
            'customers' => $this->whenLoaded('customers', function () {
                return $this->customers->map(function ($customer) {
                    return [
                        'id'    => $customer->id,
                        'name'  => $customer->name,
                        'phone' => $customer->phone,
                    ];
                });
            }),
            'price_items' => $this->whenLoaded('priceItems', function () {
                return $this->priceItems->map(function ($item) {
                    return [
                        'id'    => $item->id,
                        'name'  => $item->name,
                        'price' => (float) $item->price,
                    ];
                });
            }),

            'created_at' => $this->created_at->format('d-m-Y'),
        ];
    }
}
