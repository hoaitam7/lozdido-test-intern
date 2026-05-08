<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ContractResource extends JsonResource
{
    /**
     * @param  mixed  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'room_number' => $this->room ? $this->room->room_number : null,
            'householder_id' => $this->householder_id,
            'customer_id' => $this->customer_id,
            'primary_customer' => $this->primaryCustomer ? [
                'id' => $this->primaryCustomer->id,
                'name' => $this->primaryCustomer->name,
                'phone' => $this->primaryCustomer->phone,
                'email' => $this->primaryCustomer->email,
            ] : null,
            'customers' => CustomerResource::collection($this->whenLoaded('customers')),
            'start_date' => optional($this->start_date)->format('d/m/Y'),
            'end_date' => optional($this->end_date)->format('d/m/Y'),
            'deposit' => $this->deposit !== null ? (float) $this->deposit : null,
            'price' => $this->price !== null ? (float) $this->price : null,
            'monthly_rent' => $this->monthly_rent !== null ? (float) $this->monthly_rent : null,
            'smart_lock_passcode' => $this->formatSmartLockPasscode(),
            'status' => $this->status,
            'created_at' => $this->formatCreatedAt(),
            'updated_at' => $this->formatUpdatedAt(),
        ];
    }

    protected function formatSmartLockPasscode()
    {
        $result = $this->resource->smart_lock_passcode ?? null;

        if (!is_array($result)) {
            return null;
        }

        return [
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? null,
            'passcode' => $result['passcode'] ?? null,
            'keyboard_pwd_id' => $result['keyboard_pwd_id'] ?? null,
            'provider_response' => $result['provider_response'] ?? [],
        ];
    }
}
