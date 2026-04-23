<?php

namespace App\Http\Resources;

use App\Models\Householder;
use Illuminate\Http\Resources\Json\JsonResource;

class HouseholderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $statusLabels = [
            Householder::STATUS_ACTIVE => 'Đang hoạt động',
            Householder::STATUS_INACTIVE => 'Ngừng hoạt động',
        ];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'smartlock_account' => $this->getSmartLockAccount(),
            'status' => $statusLabels[$this->status] ?? 'Không xác định',
            'created_at' => $this->created_at ? $this->created_at->format('d-m-Y') : null,
        ];
    }
}
